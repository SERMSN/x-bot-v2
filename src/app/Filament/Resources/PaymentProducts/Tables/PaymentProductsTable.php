<?php

namespace App\Filament\Resources\PaymentProducts\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort("code")
            ->columns([
                TextColumn::make("code")->label("Код")->searchable()->sortable(),
                TextColumn::make("name")->label("Название")->searchable()->sortable(),
                TextColumn::make("entitlement_type")->label("Доступ")->badge()->sortable(),
                TextColumn::make("entitlement_quantity")->label("Кол-во")->numeric()->sortable(),
                TextColumn::make("prices_count")->label("Цены")->counts("prices"),
                TextColumn::make("is_active")->label("Активен")->badge()
                    ->formatStateUsing(fn ($state) => $state ? "Да" : "Нет")->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
