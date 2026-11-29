<?php

namespace App\Filament\Resources\PaymentOutbox\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentOutboxTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort("created_at", "desc")
            ->columns([
                TextColumn::make("event_type")->label("Событие")->badge(),
                TextColumn::make("status")->label("Статус")->badge(),
                TextColumn::make("attempts")->label("Попытки")->numeric(),
                TextColumn::make("available_at")->label("Доступно")->dateTime()->placeholder("-"),
                TextColumn::make("processed_at")->label("Обработано")->dateTime()->placeholder("-"),
                TextColumn::make("created_at")->label("Создано")->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make("status")->label("Статус")->options([
                    "pending" => "pending",
                    "processed" => "processed",
                    "failed" => "failed",
                ]),
            ]);
    }
}
