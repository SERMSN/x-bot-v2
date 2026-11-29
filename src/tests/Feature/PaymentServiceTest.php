<?php

namespace Tests\Feature;

use App\Models\PaymentEntitlement;
use App\Models\PaymentIntent;
use App\Models\PaymentOutbox;
use App\Models\PaymentPrice;
use App\Models\PaymentProduct;
use App\Payments\Services\EntitlementService;
use App\Payments\Services\PaymentService;
use DefStudio\Telegraph\DTO\SuccessfulPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private function product(): PaymentProduct
    {
        $product = PaymentProduct::query()->create([
            "code" => "vin.reports.5",
            "name" => "5 отчётов",
            "description" => "Пакет из 5 отчётов",
            "type" => "one_time",
            "entitlement_type" => "vin_report",
            "entitlement_quantity" => 5,
            "is_active" => true,
        ]);

        PaymentPrice::query()->create([
            "payment_product_id" => $product->id,
            "provider" => "telegram_stars",
            "currency" => "XTR",
            "amount_minor" => 300,
            "is_active" => true,
        ]);

        return $product;
    }

    private function successfulPayment(PaymentIntent $intent): SuccessfulPayment
    {
        return SuccessfulPayment::fromArray([
            "currency" => "XTR",
            "total_amount" => $intent->amount_minor,
            "invoice_payload" => $intent->payload,
            "telegram_payment_charge_id" => "tg-charge-1",
            "provider_payment_charge_id" => "prov-charge-1",
        ]);
    }

    public function test_it_creates_a_stars_instruction_and_grants_entitlements_once(): void
    {
        $this->product();

        $service = app(PaymentService::class);
        $key = "telegram:bot:1:chat:100";
        $intent = $service->createIntent($key, "vin.reports.5", "telegram_stars");

        $instruction = $service->instruction($intent);

        $this->assertSame("telegram_invoice", $instruction->type);
        $this->assertSame("XTR", $instruction->currency);
        $this->assertSame("", $instruction->providerToken);
        $this->assertSame($intent->payload, $instruction->payload);
        $this->assertSame(300, $instruction->prices[0]["amount"]);

        $result = $service->confirmTelegramPayment($this->successfulPayment($intent), "100");

        $this->assertFalse($result->alreadyProcessed);
        $this->assertSame(5, $result->balance);
        $this->assertSame(5, $result->entitlement->quantity_total);
        $this->assertDatabaseHas("payment_intents", [
            "id" => $intent->id,
            "status" => "paid",
            "provider_payment_id" => "tg-charge-1",
        ]);
        $this->assertDatabaseCount("payment_entitlements", 1);
        $this->assertDatabaseCount("payment_outbox", 1);

        $again = $service->confirmTelegramPayment($this->successfulPayment($intent), "100");

        $this->assertTrue($again->alreadyProcessed);
        $this->assertSame(5, $again->balance);
        $this->assertDatabaseCount("payment_entitlements", 1);
        $this->assertDatabaseCount("payment_outbox", 1);
    }

    public function test_it_consumes_entitlements_idempotently(): void
    {
        $this->product();

        $service = app(PaymentService::class);
        $key = "telegram:bot:1:chat:101";
        $intent = $service->createIntent($key, "vin.reports.5", "telegram_stars");
        $service->confirmTelegramPayment($this->successfulPayment($intent), "101");

        $entitlements = app(EntitlementService::class);
        $first = $entitlements->consume($key, "vin_report", 2, "vin:test:1");

        $this->assertSame(["before" => 5, "after" => 3], $first);

        $again = $entitlements->consume($key, "vin_report", 2, "vin:test:1");

        $this->assertSame(["before" => 5, "after" => 3], $again);
        $this->assertSame(3, $entitlements->balance($key, "vin_report"));
        $this->assertSame(2, PaymentEntitlement::query()->firstOrFail()->quantity_used);
    }
}
