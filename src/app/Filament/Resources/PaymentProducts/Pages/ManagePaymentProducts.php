<?php

namespace App\Filament\Resources\PaymentProducts\Pages;

use App\Filament\Resources\PaymentProducts\PaymentProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentProducts extends ManageRecords
{
    protected static string $resource = PaymentProductResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
