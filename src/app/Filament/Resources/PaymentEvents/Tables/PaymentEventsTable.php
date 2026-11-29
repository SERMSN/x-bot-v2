<?php

namespace App\Filament\Resources\PaymentEvents\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort("created_at", "desc")
            ->columns([
                TextColumn::make("provider")->label("Провайдер")->badge(),
                TextColumn::make("external_event_id")->label("Внешний ID")->searchable()->limit(40),
                TextColumn::make("event_type")->label("Тип"),
                TextColumn::make("processed_at")->label("Обработано")->dateTime()->placeholder("-"),
                TextColumn::make("created_at")->label("Получено")->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make("provider")->label("Провайдер")->options([
                    "telegram_stars" => "Telegram Stars",
                ]),
            ]);
    }
}
