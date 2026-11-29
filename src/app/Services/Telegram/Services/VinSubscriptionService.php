<?php

namespace App\Services\Telegram\Services;

use App\Models\SubscriptionPlan;
use App\Models\TelegraphChat;
use Illuminate\Support\Collection;

class VinSubscriptionService
{
    public function __construct(
        private readonly VinReportBalanceService $balances,
    ) {}

    public function getFullReportsRemaining(TelegraphChat $chat): int
    {
        return $this->balances->remaining($chat);
    }

    /**
     * @return Collection<int, SubscriptionPlan>
     */
    public function getSubscriptionPlans(int $botId): Collection
    {
        return SubscriptionPlan::query()
            ->active()
            ->where(function ($query) use ($botId) {
                $query
                    ->whereNull("telegraph_bot_id")
                    ->orWhere("telegraph_bot_id", $botId);
            })
            ->orderByRaw("CASE WHEN telegraph_bot_id IS NULL THEN 1 ELSE 0 END")
            ->orderBy("sort_order")
            ->orderBy("report_count")
            ->get()
            ->groupBy("report_count")
            ->map(fn ($group) => $group->first())
            ->values();
    }

    public function findSubscriptionPlan(int $botId, int $planId): ?SubscriptionPlan
    {
        return $this->getSubscriptionPlans($botId)->firstWhere("id", $planId);
    }

}
