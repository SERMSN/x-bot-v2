<?php

namespace App\Payments\Services;

use App\Models\PaymentCustomer;
use App\Models\PaymentEntitlement;
use App\Models\PaymentEntitlementLedger;
use App\Models\PaymentIntent;
use App\Models\PaymentProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EntitlementService
{
    public function balance(string $customerKey, string $type): int
    {
        $customer = PaymentCustomer::query()
            ->where("customer_key", $customerKey)
            ->first();

        if ($customer === null) {
            return 0;
        }

        return (int) PaymentEntitlement::query()
            ->where("payment_customer_id", $customer->id)
            ->where("type", $type)
            ->where("status", "active")
            ->where(function ($query) {
                $query->whereNull("expires_at")
                    ->orWhere("expires_at", ">", now());
            })
            ->get()
            ->sum(fn (PaymentEntitlement $entitlement) => $entitlement->remaining());
    }

    public function grantForIntent(PaymentIntent $intent): PaymentEntitlement
    {
        return DB::transaction(function () use ($intent): PaymentEntitlement {
            $intent->loadMissing(["product", "customer"]);

            $idempotencyKey = "grant:intent:{$intent->id}";
            $existing = PaymentEntitlementLedger::query()
                ->where("idempotency_key", $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing->entitlement()->firstOrFail();
            }

            return $this->createEntitlement(
                customer: $intent->customer,
                product: $intent->product,
                intent: $intent,
                quantity: (int) $intent->product->entitlement_quantity,
                type: (string) $intent->product->entitlement_type,
                durationDays: $intent->product->entitlement_duration_days,
                reference: "intent:{$intent->id}",
                idempotencyKey: $idempotencyKey,
            );
        });
    }

    public function grantManual(
        string $customerKey,
        string $type,
        int $quantity,
        string $reference,
        array $meta = [],
    ): PaymentEntitlement {
        return DB::transaction(function () use ($customerKey, $type, $quantity, $reference, $meta): PaymentEntitlement {
            $customer = $this->customer($customerKey);
            $idempotencyKey = "grant:manual:" . sha1("{$customerKey}:{$type}:{$reference}");

            $existing = PaymentEntitlementLedger::query()
                ->where("idempotency_key", $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing->entitlement()->firstOrFail();
            }

            return $this->createEntitlement(
                customer: $customer,
                product: null,
                intent: null,
                quantity: $quantity,
                type: $type,
                durationDays: null,
                reference: $reference,
                idempotencyKey: $idempotencyKey,
                meta: $meta,
            );
        });
    }

    /**
     * @return array{before: int, after: int}|null
     */
    public function consume(
        string $customerKey,
        string $type,
        int $quantity,
        string $reference,
    ): ?array {
        if ($quantity < 1) {
            return null;
        }

        return DB::transaction(function () use ($customerKey, $type, $quantity, $reference): ?array {
            $customer = PaymentCustomer::query()
                ->where("customer_key", $customerKey)
                ->first();

            if ($customer === null) {
                return null;
            }

            $idempotencyKey = "consume:" . sha1("{$customerKey}:{$type}:{$reference}");
            $existing = PaymentEntitlementLedger::query()
                ->where("entry_type", "consume")
                ->where("reference", $reference)
                ->whereHas("entitlement", function ($query) use ($customer, $type) {
                    $query->where("payment_customer_id", $customer->id)
                        ->where("type", $type);
                })
                ->first();

            if ($existing !== null) {
                $meta = $existing->meta ?? [];
                return [
                    "before" => (int) ($meta["before"] ?? 0),
                    "after" => (int) ($meta["after"] ?? 0),
                ];
            }

            $entitlements = PaymentEntitlement::query()
                ->where("payment_customer_id", $customer->id)
                ->where("type", $type)
                ->where("status", "active")
                ->where(function ($query) {
                    $query->whereNull("expires_at")
                        ->orWhere("expires_at", ">", now());
                })
                ->orderByRaw("CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END")
                ->orderBy("expires_at")
                ->orderBy("id")
                ->lockForUpdate()
                ->get();

            $before = (int) $entitlements->sum(
                fn (PaymentEntitlement $entitlement) => $entitlement->remaining(),
            );

            if ($before < $quantity) {
                return null;
            }

            $left = $quantity;
            foreach ($entitlements as $entitlement) {
                if ($left < 1) {
                    break;
                }

                $take = min($left, $entitlement->remaining());
                if ($take < 1) {
                    continue;
                }

                $entitlement->quantity_used += $take;
                $entitlement->save();

                PaymentEntitlementLedger::query()->create([
                    "payment_entitlement_id" => $entitlement->id,
                    "payment_intent_id" => null,
                    "entry_type" => "consume",
                    "quantity" => -$take,
                    "reference" => $reference,
                    "idempotency_key" => "{$idempotencyKey}:{$entitlement->id}",
                    "meta" => [
                        "before" => $before,
                        "after" => $before - $quantity,
                    ],
                ]);

                $left -= $take;
            }

            return [
                "before" => $before,
                "after" => $before - $quantity,
            ];
        });
    }

    public function customer(string $customerKey): PaymentCustomer
    {
        return PaymentCustomer::query()->firstOrCreate(
            ["customer_key" => $customerKey],
            ["display_name" => null],
        );
    }

    private function createEntitlement(
        PaymentCustomer $customer,
        ?PaymentProduct $product,
        ?PaymentIntent $intent,
        int $quantity,
        string $type,
        ?int $durationDays,
        string $reference,
        string $idempotencyKey,
        array $meta = [],
    ): PaymentEntitlement {
        $entitlement = PaymentEntitlement::query()->create([
            "payment_customer_id" => $customer->id,
            "payment_product_id" => $product?->id,
            "payment_intent_id" => $intent?->id,
            "type" => $type,
            "quantity_total" => $quantity,
            "quantity_used" => 0,
            "starts_at" => now(),
            "expires_at" => $durationDays !== null
                ? now()->addDays($durationDays)
                : null,
            "status" => "active",
            "meta" => $meta ?: null,
        ]);

        PaymentEntitlementLedger::query()->create([
            "payment_entitlement_id" => $entitlement->id,
            "payment_intent_id" => $intent?->id,
            "entry_type" => "grant",
            "quantity" => $quantity,
            "reference" => $reference,
            "idempotency_key" => $idempotencyKey,
            "meta" => $meta ?: null,
        ]);

        return $entitlement;
    }
}
