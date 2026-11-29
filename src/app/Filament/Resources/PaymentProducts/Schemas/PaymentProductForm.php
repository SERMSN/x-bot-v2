<?php

namespace App\Filament\Resources\PaymentProducts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make("code")->label("Код")->required()->maxLength(128)
                ->helperText("Например: vin.reports.10"),
            TextInput::make("name")->label("Название")->required()->maxLength(255),
            Textarea::make("description")->label("Описание")->rows(3)->maxLength(65535),
            Select::make("type")->label("Тип")->options([
                "one_time" => "Разовый",
                "subscription" => "Подписка",
                "credit_pack" => "Пакет кредитов",
            ])->default("one_time")->required(),
            TextInput::make("entitlement_type")->label("Тип доступа")->required()
                ->helperText("Например: vin_report"),
            TextInput::make("entitlement_quantity")->label("Количество")->numeric()->default(1)->required(),
            TextInput::make("entitlement_duration_days")->label("Срок доступа, дней")->numeric()->nullable()
                ->helperText("Для подписок; для пакетов оставить пустым"),
            Toggle::make("is_active")->label("Активен")->default(true),
        ]);
    }
}
