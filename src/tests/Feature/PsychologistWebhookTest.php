<?php

namespace Tests\Feature;

use App\Models\ChatLog;
use App\Models\PaymentEntitlement;
use App\Models\PsychologistProfile;
use App\Models\TelegramBot;
use App\Models\TelegraphChat;
use App\Payments\Services\EntitlementService;
use App\Payments\Support\CustomerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PsychologistWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_creates_a_profile_and_does_not_log_the_text(): void
    {
        $bot = TelegramBot::query()->create([
            "token" => "123456:psychologist-webhook-token",
            "name" => "Тихо",
            "handler_class" => "psychologist",
        ]);

        Http::fake([
            "api.telegram.org/*" => Http::response([
                "ok" => true,
                "result" => ["message_id" => 1],
            ]),
        ]);
        Http::preventStrayRequests();

        $response = $this->postJson(
            route("webhook.telegram.token", ["token" => $bot->token]),
            [
                "update_id" => 9001,
                "message" => [
                    "message_id" => 10,
                    "date" => time(),
                    "text" => "/start",
                    "from" => ["id" => 4004],
                    "chat" => ["id" => 4004, "type" => "private"],
                ],
            ],
        );

        $response->assertOk()->assertJson(["ok" => true]);

        $this->assertDatabaseHas("psychologist_profiles", [
            "telegraph_bot_id" => $bot->id,
        ]);

        $inbound = ChatLog::query()
            ->where("telegraph_bot_id", $bot->id)
            ->where("direction", "in")
            ->firstOrFail();

        $this->assertNull($inbound->message_text);
        $this->assertSame("/start", $inbound->command);
        $this->assertTrue($inbound->meta["sensitive"]);
    }

    public function test_crisis_message_triggers_safety_flow_without_ai_call(): void
    {
        $bot = TelegramBot::query()->create([
            "token" => "123456:psychologist-crisis-token",
            "name" => "Тихо",
            "handler_class" => "psychologist",
        ]);
        $chat = TelegraphChat::query()->create([
            "telegraph_bot_id" => $bot->id,
            "chat_id" => "4005",
            "name" => "Crisis chat",
        ]);
        PsychologistProfile::query()->create([
            "telegraph_bot_id" => $bot->id,
            "telegraph_chat_id" => $chat->id,
            "consent_at" => now(),
        ]);

        Http::fake([
            "api.telegram.org/*" => Http::response([
                "ok" => true,
                "result" => ["message_id" => 1],
            ]),
        ]);
        Http::preventStrayRequests();

        $this->postJson(
            route("webhook.telegram.token", ["token" => $bot->token]),
            [
                "update_id" => 9002,
                "message" => [
                    "message_id" => 11,
                    "date" => time(),
                    "text" => "Иногда я думаю, что не хочу жить",
                    "from" => ["id" => 4005],
                    "chat" => ["id" => 4005, "type" => "private"],
                ],
            ],
        )->assertOk();

        $this->assertDatabaseHas("psychologist_events", [
            "psychologist_profile_id" => 1,
            "event_type" => "crisis_detected",
        ]);
        $this->assertDatabaseHas("psychologist_sessions", [
            "psychologist_profile_id" => 1,
            "safety_flags" => 1,
        ]);
        $this->assertNull(
            ChatLog::query()
                ->where("telegraph_bot_id", $bot->id)
                ->where("direction", "in")
                ->firstOrFail()
                ->message_text,
        );
    }

    public function test_a_paid_message_is_consumed_after_a_successful_reply(): void
    {
        Cache::flush();

        config([
            "psychologist.api.key" => "test-key",
            "psychologist.api.base_url" => "https://api.deepseek.com",
            "psychologist.api.model" => "deepseek-flash",
        ]);

        $bot = TelegramBot::query()->create([
            "token" => "123456:psychologist-paid-token",
            "name" => "Тихо",
            "handler_class" => "psychologist",
        ]);
        $chat = TelegraphChat::query()->create([
            "telegraph_bot_id" => $bot->id,
            "chat_id" => "7007",
            "name" => "Paid chat",
        ]);
        $profile = PsychologistProfile::query()->create([
            "telegraph_bot_id" => $bot->id,
            "telegraph_chat_id" => $chat->id,
            "consent_at" => now(),
        ]);

        app(EntitlementService::class)->grantManual(
            CustomerKey::telegram($bot->id, $chat->chat_id),
            "psychologist_message",
            2,
            "test:psychologist:paid",
        );

        Http::fake([
            "api.telegram.org/*" => Http::response(["ok" => true, "result" => ["message_id" => 1]]),
            "api.deepseek.com/*" => Http::response([
                "choices" => [[
                    "message" => ["content" => "Я рядом. Что сейчас происходит?"],
                ]],
                "usage" => ["prompt_tokens" => 100, "completion_tokens" => 20],
            ]),
        ]);
        Http::preventStrayRequests();

        $this->postJson(
            route("webhook.telegram.token", ["token" => $bot->token]),
            [
                "update_id" => 9100,
                "message" => [
                    "message_id" => 21,
                    "date" => time(),
                    "text" => "Мне тревожно",
                    "from" => ["id" => 7007],
                    "chat" => ["id" => 7007, "type" => "private"],
                ],
            ],
        )->assertOk();

        $this->assertSame(1, PaymentEntitlement::query()->firstOrFail()->quantity_used);
        $this->assertDatabaseHas("psychologist_sessions", [
            "psychologist_profile_id" => $profile->id,
            "user_messages" => 1,
        ]);
    }

    public function test_first_consent_grants_five_welcome_messages(): void
    {
        Cache::flush();

        $bot = TelegramBot::query()->create([
            "token" => "123456:psychologist-welcome-token",
            "name" => "Тихо",
            "handler_class" => "psychologist",
        ]);

        Http::fake([
            "api.telegram.org/*" => Http::response(["ok" => true, "result" => ["message_id" => 1]]),
        ]);
        Http::preventStrayRequests();

        $this->postJson(
            route("webhook.telegram.token", ["token" => $bot->token]),
            [
                "update_id" => 9200,
                "callback_query" => [
                    "id" => 123,
                    "from" => ["id" => 8008, "is_bot" => false, "first_name" => "Test"],
                    "message" => [
                        "message_id" => 30,
                        "date" => time(),
                        "chat" => ["id" => 8008, "type" => "private"],
                        "text" => "Согласие",
                    ],
                    "data" => "action:psychologist_consent",
                ],
            ],
        )->assertOk();

        $this->assertDatabaseHas("psychologist_profiles", [
            "telegraph_bot_id" => $bot->id,
        ]);
        $this->assertDatabaseHas("payment_entitlements", [
            "type" => "psychologist_message",
            "quantity_total" => 5,
            "quantity_used" => 0,
        ]);
    }
}
