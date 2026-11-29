<?php

namespace App\Payments\Services;

use App\Models\PaymentCustomer;
use App\Models\PaymentEvent;
use App\Models\PaymentIntent;
use App\Models\PaymentOutbox;
use App\Models\PaymentProduct;
use App\Payments\DTO\PaymentInstruction;
use App\Payments\DTO\PaymentResult;
use DefStudio\Telegraph\DTO\PreCheckoutQuery;
use DefStudio\Telegraph\DTO\SuccessfulPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly EntitlementService $entitlements,
        private readonly PaymentProviderRegistry $providers,
    ) {}

    public function createIntent(
        string $customerKey,
        string $productCode,
        ?string $provider = null,
        array $meta = [],
    ): PaymentIntent {
        $provider ??= (string) config("payments.default_provider", "telegram_stars");

        $product = PaymentProduct::query()
            ->active()
            ->where("code", $productCode)
            ->firstOrFail();

        $price = $product->prices()
            ->where("provider", $provider)
            ->where("is_active", true)
            ->firstOrFail();

        $customer = $this->entitlements->customer($customerKey);
        $idempotencyKey = (string) ($meta["idempotency_key"] ?? Str::uuid());

        $existing = PaymentIntent::query()
            ->where("idempotency_key", $idempotencyKey)
            ->first();

        if ($existing !== null) {
            return $existing->load(["product", "price", "customer"]);
        }

        $intent = PaymentIntent::query()->create([
            "uuid" => (string) Str::uuid(),
            "payment_customer_id" => $customer->id,
            "payment_product_id" => $product->id,
            "payment_price_id" => $price->id,
            "provider" => $provider,
            "status" => "pending",
            "amount_minor" => (int) $price->amount_minor,
            "currency" => (string) $price->currency,
            "idempotency_key" => $idempotencyKey,
            "payload" => "pi_" . Str::lower(Str::random(40)),
            "meta" => $meta ?: null,
            "expires_at" => now()->addMinutes(30),
        ]);

        return $intent->load(["product", "price", "customer"]);
    }

    public function instruction(PaymentIntent $intent): PaymentInstruction
    {
        return $this->providers->get($intent->provider)->instruction($intent);
    }

    public function findByPayload(string $payload): ?PaymentIntent
    {
        return PaymentIntent::query()
            ->where("payload", $payload)
            ->with(["product", "price", "customer"])
            ->first();
    }

    /**
     * @return array{valid: bool, error: ?string, intent: ?PaymentIntent}
     */
    public function validatePreCheckout(PreCheckoutQuery $query): array
    {
        $intent = $this->findByPayload($query->invoicePayload());

        if ($intent === null) {
            return ["valid" => false, "error" => "Платёж не найден.", "intent" => null];
        }

        if ($intent->status !== "pending") {
            return ["valid" => false, "error" => "Счёт уже обработан.", "intent" => $intent];
        }

        if ($intent->expires_at !== null && $intent->expires_at->isPast()) {
            return ["valid" => false, "error" => "Срок счёта истёк.", "intent" => $intent];
        }

        if ($intent->amount_minor !== $query->totalAmount()
            || $intent->currency !== $query->currency()) {
            return ["valid" => false, "error" => "Изменилась сумма или валюта.", "intent" => $intent];
        }

        return ["valid" => true, "error" => null, "intent" => $intent];
    }

    public function confirmTelegramPayment(
        SuccessfulPayment $payment,
        string $telegramChatId,
    ): PaymentResult {
        return DB::transaction(function () use ($payment, $telegramChatId): PaymentResult {
            /** @var PaymentIntent $intent */
            $intent = PaymentIntent::query()
                ->where("payload", $payment->invoicePayload())
                ->lockForUpdate()
                ->firstOrFail();

            $intent->loadMissing(["product", "customer"]);

            $customerKey = (string) $intent->customer->customer_key;
            if (!str_ends_with($customerKey, ":chat:{$telegramChatId}")) {
                throw new RuntimeException("Payment customer does not match chat");
            }

            if ($intent->status === "paid") {
                $entitlement = $intent->entitlements()->firstOrFail();

                return new PaymentResult(
                    intent: $intent,
                    product: $intent->product,
                    entitlement: $entitlement,
                    balance: $this->entitlements->balance(
                        $customerKey,
                        (string) $intent->product->entitlement_type,
                    ),
                    alreadyProcessed: true,
                );
            }

            if ($intent->status !== "pending") {
                throw new RuntimeException("Payment intent is not payable");
            }

            if ($intent->amount_minor !== $payment->totalAmount()
                || $intent->currency !== $payment->currency()) {
                throw new RuntimeException("Payment amount or currency mismatch");
            }

            $chargeId = (string) $payment->telegramPaymentChargeId();
            if ($chargeId === "") {
                throw new RuntimeException("Telegram payment charge id is missing");
            }

            $duplicate = PaymentIntent::query()
                ->where("provider_payment_id", $chargeId)
                ->whereKeyNot($intent->id)
                ->exists();

            if ($duplicate) {
                throw new RuntimeException("Telegram payment charge already used");
            }

            $intent->status = "paid";
            $intent->provider_payment_id = $chargeId;
            $intent->provider_charge_id = $payment->providerPaymentChargeId() ?: null;
            $intent->paid_at = now();
            $intent->save();

            PaymentEvent::query()->firstOrCreate(
                [
                    "provider" => "telegram_stars",
                    "external_event_id" => $chargeId,
                ],
                [
                    "event_type" => "successful_payment",
                    "payload" => [
                        "intent_uuid" => $intent->uuid,
                        "currency" => $payment->currency(),
                        "total_amount" => $payment->totalAmount(),
                    ],
                    "processed_at" => now(),
                ],
            );

            $entitlement = $this->entitlements->grantForIntent($intent);

            if ((bool) config("payments.outbox.enabled", true)) {
                PaymentOutbox::query()->create([
                    "event_type" => "payment.succeeded",
                    "payload" => [
                        "intent_uuid" => $intent->uuid,
                        "customer_key" => $customerKey,
                        "product_code" => $intent->product->code,
                        "entitlement_type" => $intent->product->entitlement_type,
                        "quantity" => $intent->product->entitlement_quantity,
                        "amount_minor" => $intent->amount_minor,
                        "currency" => $intent->currency,
                    ],
                    "status" => "pending",
                    "attempts" => 0,
                    "available_at" => now(),
                ]);
            }

            return new PaymentResult(
                intent: $intent,
                product: $intent->product,
                entitlement: $entitlement,
                balance: $this->entitlements->balance(
                    $customerKey,
                    (string) $intent->product->entitlement_type,
                ),
            );
        });
    }
}
