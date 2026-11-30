<?php

namespace App\Filament\Resources\PaymentBalances\Pages;

use App\Filament\Resources\PaymentBalances\PaymentBalanceResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentBalances extends ListRecords
{
    protected static string $resource = PaymentBalanceResource::class;
}
