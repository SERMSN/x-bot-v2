<?php

namespace App\Payments\Contracts;

use App\Models\PaymentIntent;
use App\Payments\DTO\PaymentInstruction;

interface PaymentProvider
{
    public function code(): string;

    public function instruction(PaymentIntent $intent): PaymentInstruction;
}
