<?php

namespace App\Filament\Resources\PaymentProviderAccounts\Pages;

use App\Filament\Resources\PaymentProviderAccounts\PaymentProviderAccountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePaymentProviderAccounts extends ManageRecords
{
    protected static string $resource = PaymentProviderAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
