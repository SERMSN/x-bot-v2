<?php

namespace App\Filament\Resources\PaymentPrices\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentPricesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort("payment_product_id")
            ->columns([
                TextColumn::make("product.name")->label("Продукт")->searchable()->sortable(),
                TextColumn::make("provider")->label("Провайдер")->badge()->sortable(),
                TextColumn::make("currency")->label("Валюта")->sortable(),
                TextColumn::make("amount_minor")->label("Сумма")->numeric()->sortable(),
                TextColumn::make("is_active")->label("Активна")->badge()
                    ->formatStateUsing(fn ($state) => $state ? "Да" : "Нет")->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
