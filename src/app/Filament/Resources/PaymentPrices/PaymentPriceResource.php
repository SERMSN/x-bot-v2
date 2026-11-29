<?php

namespace App\Filament\Resources\PaymentPrices;

use App\Filament\Resources\PaymentPrices\Pages\ManagePaymentPrices;
use App\Filament\Resources\PaymentPrices\Schemas\PaymentPriceForm;
use App\Filament\Resources\PaymentPrices\Tables\PaymentPricesTable;
use App\Models\PaymentPrice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentPriceResource extends Resource
{
    protected static ?string $model = PaymentPrice::class;
    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Цены";
    protected static ?int $navigationSort = 401;
    protected static ?string $modelLabel = "Цена";
    protected static ?string $pluralModelLabel = "Цены";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-tag";

    public static function form(Schema $schema): Schema
    {
        return PaymentPriceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentPricesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ManagePaymentPrices::route("/")];
    }
}
