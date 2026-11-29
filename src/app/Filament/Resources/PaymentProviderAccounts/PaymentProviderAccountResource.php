<?php

namespace App\Filament\Resources\PaymentProviderAccounts;

use App\Filament\Resources\PaymentProviderAccounts\Pages\ManagePaymentProviderAccounts;
use App\Filament\Resources\PaymentProviderAccounts\Schemas\PaymentProviderAccountForm;
use App\Filament\Resources\PaymentProviderAccounts\Tables\PaymentProviderAccountsTable;
use App\Models\PaymentProviderAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentProviderAccountResource extends Resource
{
    protected static ?string $model = PaymentProviderAccount::class;
    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Провайдеры";
    protected static ?int $navigationSort = 402;
    protected static ?string $modelLabel = "Провайдер";
    protected static ?string $pluralModelLabel = "Провайдеры";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-key";

    public static function form(Schema $schema): Schema
    {
        return PaymentProviderAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentProviderAccountsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ManagePaymentProviderAccounts::route("/")];
    }
}
