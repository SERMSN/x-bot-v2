<?php

namespace App\Filament\Resources\PaymentIntents;

use App\Filament\Resources\PaymentIntents\Pages\ListPaymentIntents;
use App\Filament\Resources\PaymentIntents\Tables\PaymentIntentsTable;
use App\Models\PaymentIntent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentIntentResource extends Resource
{
    protected static ?string $model = PaymentIntent::class;
    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Платежи";
    protected static ?int $navigationSort = 403;
    protected static ?string $modelLabel = "Платёж";
    protected static ?string $pluralModelLabel = "Платежи";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-credit-card";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return PaymentIntentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ListPaymentIntents::route("/")];
    }
}
