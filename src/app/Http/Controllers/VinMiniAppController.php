<?php

namespace App\Http\Controllers;

use App\Models\TelegraphChat;
use App\Services\Telegram\Services\VinReportBalanceService;
use App\Services\Telegram\Services\VinSubscriptionService;
use Illuminate\Http\Request;

class VinMiniAppController extends Controller
{
    public function index(Request $request)
    {
        $botId = $request->integer("bot_id");
        $plans = $botId > 0
            ? app(VinSubscriptionService::class)->getSubscriptionPlans($botId)
            : collect();

        $selectedPlanId = $request->integer("plan_id");
        $chatId = trim((string) $request->query("chat_id", ""));
        $reportsRemaining = 0;

        if ($botId > 0 && $chatId !== "") {
            $chat = TelegraphChat::query()
                ->where("telegraph_bot_id", $botId)
                ->where("chat_id", $chatId)
                ->first();

            if ($chat) {
                $reportsRemaining = app(VinReportBalanceService::class)->remaining($chat);
            }
        }

        return view("vin-mini-app", [
            "plans" => $plans,
            "reportsRemaining" => $reportsRemaining,
            "selectedPlanId" => $selectedPlanId > 0 ? $selectedPlanId : null,
        ]);
    }

    public function context(Request $request)
    {
        $data = $request->validate([
            "bot_id" => ["required", "integer", "min:1"],
            "chat_id" => ["required", "string"],
        ]);
        $botId = (int) $data["bot_id"];
        $chatId = trim((string) $data["chat_id"]);
        $chat = TelegraphChat::query()
            ->where("telegraph_bot_id", $botId)
            ->where("chat_id", $chatId)
            ->first();

        return response()->json([
            "success" => true,
            "reports_remaining" => $chat === null
                ? 0
                : app(VinReportBalanceService::class)->remaining($chat),
        ]);
    }

    public function purchase(Request $request)
    {
        abort(410, "Оплата теперь доступна внутри Telegram-бота через Stars.");
    }

}
