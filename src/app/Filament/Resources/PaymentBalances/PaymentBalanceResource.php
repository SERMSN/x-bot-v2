<?php

namespace App\Filament\Resources\PaymentBalances;

use App\Filament\Resources\PaymentBalances\Pages\ListPaymentBalances;
use App\Filament\Resources\PaymentBalances\Tables\PaymentBalancesTable;
use App\Models\PaymentCustomer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentBalanceResource extends Resource
{
    protected static ?string $model = PaymentCustomer::class;

    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Балансы клиентов";
    protected static ?int $navigationSort = 399;
    protected static ?string $modelLabel = "Баланс клиента";
    protected static ?string $pluralModelLabel = "Балансы клиентов";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-wallet";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return PaymentBalancesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ListPaymentBalances::route("/")];
    }
}
