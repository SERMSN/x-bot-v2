<?php

namespace App\Payments\Services;

use App\Payments\Contracts\PaymentProvider;
use RuntimeException;

class PaymentProviderRegistry
{
    /** @var array<string, PaymentProvider> */
    private array $providers = [];

    /**
     * @param iterable<PaymentProvider> $providers
     */
    public function __construct(iterable $providers)
    {
        foreach ($providers as $provider) {
            $this->providers[$provider->code()] = $provider;
        }
    }

    public function get(string $code): PaymentProvider
    {
        if (!isset($this->providers[$code])) {
            throw new RuntimeException("Payment provider not found: {$code}");
        }

        return $this->providers[$code];
    }
}
