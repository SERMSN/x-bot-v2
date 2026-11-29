<?php

namespace App\Filament\Resources\PaymentProviderAccounts\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentProviderAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make("provider")->label("Провайдер")->badge()->sortable(),
                TextColumn::make("name")->label("Название")->searchable()->sortable(),
                TextColumn::make("owner_key")->label("Владелец")->placeholder("Глобальный"),
                TextColumn::make("is_active")->label("Активен")->badge()
                    ->formatStateUsing(fn ($state) => $state ? "Да" : "Нет")->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
