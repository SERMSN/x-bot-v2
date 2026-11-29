<?php

namespace App\Filament\Resources\PaymentEvents;

use App\Filament\Resources\PaymentEvents\Pages\ListPaymentEvents;
use App\Filament\Resources\PaymentEvents\Tables\PaymentEventsTable;
use App\Models\PaymentEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PaymentEventResource extends Resource
{
    protected static ?string $model = PaymentEvent::class;
    protected static string|UnitEnum|null $navigationGroup = "Платежи";
    protected static ?string $navigationLabel = "События провайдера";
    protected static ?int $navigationSort = 404;
    protected static ?string $modelLabel = "Событие";
    protected static ?string $pluralModelLabel = "События";
    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-bolt";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return PaymentEventsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ["index" => ListPaymentEvents::route("/")];
    }
}
