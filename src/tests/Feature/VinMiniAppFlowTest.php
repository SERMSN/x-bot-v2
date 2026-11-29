<?php

namespace Tests\Feature;

use App\Models\TelegramBot;
use App\Models\TelegraphChat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VinMiniAppFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_route_is_disabled_for_simulated_payments(): void
    {
        $bot = TelegramBot::query()->create([
            'token' => 'test-token',
            'name' => 'Test Bot',
        ]);

        $chat = TelegraphChat::query()->create([
            'telegraph_bot_id' => $bot->id,
            'chat_id' => '123456',
            'name' => 'Test Chat',
            'full_reports_remaining' => 2,
        ]);

        $this->post(route('vin-mini-app.purchase'), [
            'plan_id' => 1,
            'bot_id' => $bot->id,
            'chat_id' => $chat->chat_id,
        ])->assertStatus(410);

        $chat->refresh();
        $this->assertSame(2, $chat->full_reports_remaining);
    }

    public function test_mini_app_uses_real_purchase_request_and_closes_telegram_app_after_success(): void
    {
        $response = $this->get(route('vin-mini-app', [
            'bot_id' => 42,
            'chat_id' => '123456',
        ]));

        $response->assertOk();
        $response->assertSee('fetch(', false);
        $response->assertSee('telegramApp.close()', false);
        $response->assertSee('event.preventDefault();', false);
    }
}
