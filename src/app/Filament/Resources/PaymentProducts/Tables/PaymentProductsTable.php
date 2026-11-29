<?php

namespace App\Filament\Resources\PaymentProducts\Tables;

use App\Models\PaymentProduct;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with("prices"))
            ->defaultSort("code")
            ->columns([
                TextColumn::make("code")->label("Код")->searchable()->sortable(),
                TextColumn::make("name")->label("Название")->searchable()->sortable(),
                TextColumn::make("entitlement_type")->label("Доступ")->badge()->sortable(),
                TextColumn::make("entitlement_quantity")->label("Кол-во")->numeric()->sortable(),
                TextColumn::make("stars_price")
                    ->label("Цена Stars")
                    ->getStateUsing(function (PaymentProduct $record): string {
                        $prices = $record->prices
                            ->where("provider", "telegram_stars")
                            ->where("is_active", true);

                        return $prices->isEmpty()
                            ? "—"
                            : $prices
                                ->map(fn ($price) => "{$price->amount_minor} ⭐")
                                ->implode(" / ");
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === "—" ? "gray" : "success"),
                TextColumn::make("prices_count")
                    ->label("Цен в разделе")
                    ->counts("prices")
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make("is_active")->label("Активен")->badge()
                    ->formatStateUsing(fn ($state) => $state ? "Да" : "Нет")->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
