<?php

namespace App\Services\Telegram\Services;

use App\Models\TelegraphChat;

class ReportBalanceService
{
    public function __construct(
        private readonly VinReportBalanceService $balances,
    ) {}

    public function getRemaining(TelegraphChat $chat): int
    {
        return $this->balances->remaining($chat);
    }

    public function consumeFullReport(
        TelegraphChat $chat,
        int $botId,
        string $vin,
        array $carData,
        ?string $reference = null,
    ): ?array {
        return $this->balances->consume($chat, $vin, $carData, $reference);
    }
}
