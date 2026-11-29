<?php

namespace App\Filament\Resources\PaymentPrices\Pages;

use App\Filament\Resources\PaymentPrices\PaymentPriceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentPrices extends ManageRecords
{
    protected static string $resource = PaymentPriceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
