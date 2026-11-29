<?php

namespace App\Filament\Resources\PaymentProviderAccounts\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentProviderAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make("provider")->label("Провайдер")->options([
                "telegram_stars" => "Telegram Stars",
            ])->default("telegram_stars")->required(),
            TextInput::make("name")->label("Название")->required()->maxLength(255),
            TextInput::make("owner_key")->label("Владелец")->maxLength(191)->nullable()
                ->helperText("Например: telegram:bot:1"),
            KeyValue::make("credentials")->label("Credentials")->nullable(),
            Toggle::make("is_active")->label("Активен")->default(true),
        ]);
    }
}
