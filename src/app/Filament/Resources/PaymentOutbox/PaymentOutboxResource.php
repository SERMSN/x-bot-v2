<?php

namespace App\Filament\Resources\PaymentOutbox;

use App\Filament\Resources\PaymentOutbox\Pages\ListPaymentOutbox;
use App\Filament\Resources\PaymentOutbox\Tables\PaymentOutboxTable;
use App\Models\PaymentOutbox;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentOutboxResource extends Resource
{
    protected static ?string $model = PaymentOutbox::class;
    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "Outbox";
    protected static ?int $navigationSort = 405;
    protected static ?string $modelLabel = "Событие outbox";
    protected static ?string $slug = "payment-outbox";
    protected static ?string $pluralModelLabel = "Outbox";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-arrow-path";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return PaymentOutboxTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ListPaymentOutbox::route("/")];
    }
}
