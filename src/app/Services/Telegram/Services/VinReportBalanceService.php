<?php

namespace App\Services\Telegram\Services;

use App\Models\TelegraphChat;
use App\Payments\Services\EntitlementService;
use App\Payments\Support\CustomerKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VinReportBalanceService
{
    public const ENTITLEMENT_TYPE = "vin_report";

    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function remaining(TelegraphChat $chat): int
    {
        $this->importLegacyBalance($chat);

        return $this->entitlements->balance(
            $this->customerKey($chat),
            self::ENTITLEMENT_TYPE,
        );
    }

    /**
     * @return array{before: int, after: int}|null
     */
    public function consume(
        TelegraphChat $chat,
        string $vin,
        array $carData = [],
        ?string $reference = null,
    ): ?array {
        $this->importLegacyBalance($chat);

        $reference ??= "vin:{$chat->telegraph_bot_id}:{$chat->id}:{$vin}:" . Str::uuid();

        return $this->entitlements->consume(
            $this->customerKey($chat),
            self::ENTITLEMENT_TYPE,
            1,
            $reference,
        );
    }

    public function customerKey(TelegraphChat $chat): string
    {
        return CustomerKey::telegram((int) $chat->telegraph_bot_id, (string) $chat->chat_id);
    }

    private function importLegacyBalance(TelegraphChat $chat): void
    {
        if (!(bool) config("payments.legacy.import_vin_balances", true)) {
            return;
        }

        if ((int) $chat->full_reports_remaining <= 0) {
            return;
        }

        DB::transaction(function () use ($chat): void {
            /** @var TelegraphChat|null $locked */
            $locked = TelegraphChat::query()
                ->whereKey($chat->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null || (int) $locked->full_reports_remaining <= 0) {
                return;
            }

            $quantity = (int) $locked->full_reports_remaining;
            $reference = "legacy:vin:{$locked->telegraph_bot_id}:{$locked->id}";

            $this->entitlements->grantManual(
                $this->customerKey($locked),
                self::ENTITLEMENT_TYPE,
                $quantity,
                $reference,
                ["source" => "legacy_full_reports_remaining"],
            );

            $locked->full_reports_remaining = 0;
            $locked->save();

            $chat->full_reports_remaining = 0;
        });
    }
}
