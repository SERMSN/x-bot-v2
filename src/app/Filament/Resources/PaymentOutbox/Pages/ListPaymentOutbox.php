<?php

namespace App\Filament\Resources\PaymentOutbox\Pages;

use App\Filament\Resources\PaymentOutbox\PaymentOutboxResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentOutbox extends ListRecords
{
    protected static string $resource = PaymentOutboxResource::class;
}
