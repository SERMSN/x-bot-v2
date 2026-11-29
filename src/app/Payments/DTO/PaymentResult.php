<?php

namespace App\Payments\DTO;

use App\Models\PaymentEntitlement;
use App\Models\PaymentIntent;
use App\Models\PaymentProduct;

class PaymentResult
{
    public function __construct(
        public readonly PaymentIntent $intent,
        public readonly PaymentProduct $product,
        public readonly PaymentEntitlement $entitlement,
        public readonly int $balance,
        public readonly bool $alreadyProcessed = false,
    ) {}
}
