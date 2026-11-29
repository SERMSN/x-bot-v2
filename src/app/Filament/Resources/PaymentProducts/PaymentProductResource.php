<?php

namespace App\Filament\Resources\PaymentProducts;

use App\Filament\Resources\PaymentProducts\Pages\ManagePaymentProducts;
use App\Filament\Resources\PaymentProducts\Schemas\PaymentProductForm;
use App\Filament\Resources\PaymentProducts\Tables\PaymentProductsTable;
use App\Models\PaymentProduct;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentProductResource extends Resource
{
    protected static ?string $model = PaymentProduct::class;

    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Продукты";
    protected static ?int $navigationSort = 400;
    protected static ?string $modelLabel = "Продукт";
    protected static ?string $pluralModelLabel = "Продукты";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-shopping-bag";

    public static function form(Schema $schema): Schema
    {
        return PaymentProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentProductsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ManagePaymentProducts::route("/")];
    }
}
