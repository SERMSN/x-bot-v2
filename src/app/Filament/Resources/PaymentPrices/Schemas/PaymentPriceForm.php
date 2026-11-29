<?php

namespace App\Filament\Resources\PaymentPrices\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentPriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make("payment_product_id")->label("Продукт")
                ->relationship("product", "name")->searchable()->preload()->required(),
            Select::make("provider")->label("Провайдер")->options([
                "telegram_stars" => "Telegram Stars",
            ])->default("telegram_stars")->required(),
            TextInput::make("currency")->label("Валюта")->default("XTR")->required()->maxLength(3),
            TextInput::make("amount_minor")->label("Сумма (Stars / копейки)")
                ->numeric()->required()->minValue(1),
            Toggle::make("is_active")->label("Активна")->default(true),
        ]);
    }
}
