<?php

namespace App\Payments\Events;

use App\Models\PaymentOutbox;
use Illuminate\Foundation\Events\Dispatchable;

class PaymentSucceeded
{
    use Dispatchable;

    public function __construct(public readonly PaymentOutbox $outbox) {}
}
