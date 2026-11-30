<?php

namespace Tests\Feature;

use App\Models\PaymentEntitlement;
use App\Models\TelegramBot;
use App\Models\TelegraphChat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DivinationPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_grants_five_generations_and_predict_consumes_one(): void
    {
        $bot = TelegramBot::query()->create([
            "token" => "123456:divination-payment-token",
            "name" => "Оракул",
            "handler_class" => "divination",
        ]);
        $chat = TelegraphChat::query()->create([
            "telegraph_bot_id" => $bot->id,
            "chat_id" => "8108",
            "name" => "Oracle chat",
        ]);

        Http::fake([
            "api.telegram.org/*" => Http::response(["ok" => true, "result" => ["message_id" => 1]]),
        ]);
        Http::preventStrayRequests();

        $this->postJson(route("webhook.telegram.token", ["token" => $bot->token]), [
            "update_id" => 100,
            "message" => [
                "message_id" => 1,
                "date" => time(),
                "text" => "/start",
                "from" => ["id" => 8108],
                "chat" => ["id" => 8108, "type" => "private"],
            ],
        ])->assertOk();

        $this->assertDatabaseHas("payment_entitlements", [
            "payment_customer_id" => 1,
            "type" => "divination_generation",
            "quantity_total" => 5,
            "quantity_used" => 0,
        ]);

        $this->postJson(route("webhook.telegram.token", ["token" => $bot->token]), [
            "update_id" => 101,
            "message" => [
                "message_id" => 2,
                "date" => time(),
                "text" => "/predict",
                "from" => ["id" => 8108],
                "chat" => ["id" => 8108, "type" => "private"],
            ],
        ])->assertOk();

        $this->assertSame(5, PaymentEntitlement::query()->firstOrFail()->quantity_total);
        $this->assertSame(1, PaymentEntitlement::query()->firstOrFail()->quantity_used);
    }
}
