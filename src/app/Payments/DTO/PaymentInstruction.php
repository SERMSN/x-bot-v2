<?php

namespace App\Payments\DTO;

class PaymentInstruction
{
    /**
     * @param array<int, array{label: string, amount: int}> $prices
     */
    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $description,
        public readonly string $payload,
        public readonly string $currency,
        public readonly string $providerToken,
        public readonly array $prices,
        public readonly int $intentId,
    ) {}
}
