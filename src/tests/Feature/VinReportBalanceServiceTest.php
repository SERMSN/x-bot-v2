<?php

namespace Tests\Feature;

use App\Models\PaymentEntitlement;
use App\Models\TelegramBot;
use App\Models\TelegraphChat;
use App\Services\Telegram\Services\VinReportBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VinReportBalanceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_legacy_balance_and_consumes_from_entitlements(): void
    {
        $bot = TelegramBot::query()->create([
            "token" => "vin-balance-token",
            "name" => "VIN",
            "handler_class" => "vin",
        ]);
        $chat = TelegraphChat::query()->create([
            "telegraph_bot_id" => $bot->id,
            "chat_id" => "5005",
            "name" => "VIN chat",
            "full_reports_remaining" => 3,
        ]);

        $service = app(VinReportBalanceService::class);

        $this->assertSame(3, $service->remaining($chat));
        $chat->refresh();
        $this->assertSame(0, (int) $chat->full_reports_remaining);
        $this->assertSame(1, PaymentEntitlement::query()->count());

        $consumed = $service->consume($chat, "XW8ZZZ61ZJG012345", [], "vin:test:consume:1");

        $this->assertSame(["before" => 3, "after" => 2], $consumed);
        $this->assertSame(2, $service->remaining($chat));
    }
}
