<?php

namespace Tests\Feature;

use App\Models\PaymentPrice;
use App\Models\PaymentProduct;
use App\Models\TelegramBot;
use App\Models\TelegraphChat;
use App\Payments\Services\PaymentService;
use App\Payments\Support\CustomerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_pre_checkout_and_successful_payment_are_handled(): void
    {
        $bot = TelegramBot::query()->create([
            "token" => "123456:payment-test-token",
            "name" => "VIN",
            "handler_class" => "vin",
        ]);
        $chat = TelegraphChat::query()->create([
            "telegraph_bot_id" => $bot->id,
            "chat_id" => "6006",
            "name" => "VIN chat",
        ]);

        $product = PaymentProduct::query()->create([
            "code" => "vin.reports.5",
            "name" => "5 отчётов",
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

        $intent = app(PaymentService::class)->createIntent(
            CustomerKey::telegram($bot->id, $chat->chat_id),
            $product->code,
            "telegram_stars",
        );

        Http::fake([
            "api.telegram.org/*" => Http::response(["ok" => true, "result" => ["message_id" => 1]]),
        ]);
        Http::preventStrayRequests();

        $this->postJson(route("webhook.telegram.token", ["token" => $bot->token]), [
            "update_id" => 1001,
            "pre_checkout_query" => [
                "id" => 11,
                "from" => ["id" => 6006, "is_bot" => false, "first_name" => "Test"],
                "currency" => "XTR",
                "total_amount" => 300,
                "invoice_payload" => $intent->payload,
            ],
        ])->assertOk();

        $this->postJson(route("webhook.telegram.token", ["token" => $bot->token]), [
            "update_id" => 1002,
            "message" => [
                "message_id" => 12,
                "date" => time(),
                "from" => ["id" => 6006, "is_bot" => false, "first_name" => "Test"],
                "chat" => ["id" => 6006, "type" => "private"],
                "successful_payment" => [
                    "currency" => "XTR",
                    "total_amount" => 300,
                    "invoice_payload" => $intent->payload,
                    "telegram_payment_charge_id" => "charge-web-1",
                    "provider_payment_charge_id" => "provider-web-1",
                ],
            ],
        ])->assertOk();

        $this->assertDatabaseHas("payment_intents", [
            "id" => $intent->id,
            "status" => "paid",
            "provider_payment_id" => "charge-web-1",
        ]);
        $this->assertDatabaseHas("payment_entitlements", [
            "payment_customer_id" => $intent->payment_customer_id,
            "type" => "vin_report",
            "quantity_total" => 5,
        ]);
        $this->assertDatabaseHas("payment_outbox", [
            "event_type" => "payment.succeeded",
            "status" => "pending",
        ]);
    }
}
