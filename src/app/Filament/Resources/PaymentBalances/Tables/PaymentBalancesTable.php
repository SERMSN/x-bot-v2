<?php

namespace App\Filament\Resources\PaymentBalances\Tables;

use App\Models\PaymentCustomer;
use App\Models\PaymentEntitlement;
use App\Models\PaymentProduct;
use App\Models\TelegramBot;
use App\Payments\Services\EntitlementService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PaymentBalancesTable
{
    public static function configure(Table $table): Table
    {
        $botNames = TelegramBot::query()->pluck("name", "id");

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                "entitlements" => fn ($query) => $query->where("status", "active"),
            ]))
            ->defaultSort("updated_at", "desc")
            ->columns([
                TextColumn::make("customer_key")
                    ->label("Клиент")
                    ->searchable()
                    ->limit(48)
                    ->copyable(),
                TextColumn::make("bot_name")
                    ->label("Бот")
                    ->getStateUsing(fn (PaymentCustomer $record) => self::botName($record, $botNames))
                    ->badge()
                    ->color("info"),
                TextColumn::make("chat_id")
                    ->label("Чат")
                    ->getStateUsing(fn (PaymentCustomer $record) => self::parts($record)[1] ?? "—")
                    ->copyable(),
                TextColumn::make("vin_balance")
                    ->label("VIN-отчёты")
                    ->getStateUsing(fn (PaymentCustomer $record) => self::balance($record, "vin_report"))
                    ->badge()
                    ->color("success"),
                TextColumn::make("psychologist_balance")
                    ->label("Сообщения «Тихо»")
                    ->getStateUsing(fn (PaymentCustomer $record) => self::balance($record, "psychologist_message"))
                    ->badge()
                    ->color("warning"),
                TextColumn::make("other_balances")
                    ->label("Другие")
                    ->getStateUsing(fn (PaymentCustomer $record) => self::otherBalances($record))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make("updated_at")
                    ->label("Обновлено")
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make("bot_id")
                    ->label("Бот")
                    ->options($botNames)
                    ->query(function (Builder $query, array $data): Builder {
                        $botId = $data["value"] ?? null;

                        return $botId
                            ? $query->where("customer_key", "like", "telegram:bot:{$botId}:%")
                            : $query;
                    }),
            ])
            ->recordActions([
                Action::make("credit")
                    ->label("Начислить")
                    ->icon("heroicon-o-plus-circle")
                    ->color("success")
                    ->modalHeading("Начислить баланс вручную")
                    ->modalDescription("Начисление пройдёт мимо оплаты и будет записано в ledger.")
                    ->modalSubmitActionLabel("Начислить")
                    ->schema([
                        Select::make("entitlement_type")
                            ->label("Тип баланса")
                            ->options(fn () => self::typeOptions())
                            ->required(),
                        TextInput::make("quantity")
                            ->label("Количество")
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->required(),
                        Textarea::make("comment")
                            ->label("Комментарий")
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->action(function (PaymentCustomer $record, array $data): void {
                        $type = (string) $data["entitlement_type"];
                        $quantity = max(1, (int) $data["quantity"]);

                        app(EntitlementService::class)->grantManual(
                            $record->customer_key,
                            $type,
                            $quantity,
                            "admin:" . Str::uuid(),
                            [
                                "source" => "admin_manual",
                                "admin_id" => auth()->id(),
                                "comment" => $data["comment"] ?? null,
                            ],
                        );

                        Notification::make()
                            ->title("Баланс начислен")
                            ->body("{$quantity} × {$type}")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function typeOptions(): array
    {
        $options = PaymentProduct::query()
            ->select("entitlement_type")
            ->distinct()
            ->pluck("entitlement_type", "entitlement_type")
            ->all();

        return $options ?: [
            "vin_report" => "vin_report",
            "psychologist_message" => "psychologist_message",
        ];
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private static function parts(PaymentCustomer $customer): array
    {
        if (preg_match('/^telegram:bot:(\d+):chat:(.+)$/', $customer->customer_key, $matches) !== 1) {
            return [null, null];
        }

        return [(int) $matches[1], (string) $matches[2]];
    }

    private static function botName(PaymentCustomer $customer, $botNames): string
    {
        [$botId] = self::parts($customer);

        return $botId !== null
            ? (string) ($botNames[$botId] ?? "Бот #{$botId}")
            : "—";
    }

    private static function balance(PaymentCustomer $customer, string $type): int
    {
        return (int) $customer->entitlements
            ->filter(fn (PaymentEntitlement $entitlement) => $entitlement->type === $type)
            ->filter(fn (PaymentEntitlement $entitlement) => $entitlement->expires_at === null
                || $entitlement->expires_at->isFuture())
            ->sum(fn (PaymentEntitlement $entitlement) => $entitlement->remaining());
    }

    private static function otherBalances(PaymentCustomer $customer): string
    {
        $known = ["vin_report", "psychologist_message"];
        $groups = $customer->entitlements
            ->filter(fn (PaymentEntitlement $entitlement) => !in_array($entitlement->type, $known, true))
            ->filter(fn (PaymentEntitlement $entitlement) => $entitlement->expires_at === null
                || $entitlement->expires_at->isFuture())
            ->groupBy("type")
            ->map(fn ($items, $type) => $type . ": " . $items->sum(
                fn (PaymentEntitlement $entitlement) => $entitlement->remaining(),
            ));

        return $groups->isEmpty() ? "—" : $groups->implode(", ");
    }
}
