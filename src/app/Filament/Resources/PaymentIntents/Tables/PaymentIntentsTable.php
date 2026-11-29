<?php

namespace App\Filament\Resources\PaymentIntents\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentIntentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort("created_at", "desc")
            ->columns([
                TextColumn::make("uuid")->label("UUID")->limit(12)->searchable(),
                TextColumn::make("customer.customer_key")->label("Клиент")->searchable()->limit(40),
                TextColumn::make("product.name")->label("Продукт")->searchable(),
                TextColumn::make("amount_minor")->label("Сумма")->numeric(),
                TextColumn::make("currency")->label("Валюта"),
                TextColumn::make("provider")->label("Провайдер")->badge(),
                TextColumn::make("status")->label("Статус")->badge(),
                TextColumn::make("paid_at")->label("Оплачен")->dateTime()->placeholder("-"),
                TextColumn::make("created_at")->label("Создан")->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make("status")->label("Статус")->options([
                    "pending" => "pending",
                    "paid" => "paid",
                    "failed" => "failed",
                    "canceled" => "canceled",
                    "refunded" => "refunded",
                ]),
                SelectFilter::make("provider")->label("Провайдер")->options([
                    "telegram_stars" => "Telegram Stars",
                ]),
            ]);
    }
}
