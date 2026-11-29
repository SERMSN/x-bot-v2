<?php

namespace App\Payments\Telegram;

use App\Models\PaymentIntent;
use App\Payments\Contracts\PaymentProvider;
use App\Payments\DTO\PaymentInstruction;
use Illuminate\Support\Str;
use RuntimeException;

class TelegramStarsProvider implements PaymentProvider
{
    public function code(): string
    {
        return "telegram_stars";
    }

    public function instruction(PaymentIntent $intent): PaymentInstruction
    {
        $intent->loadMissing(["product", "price"]);

        if ($intent->currency !== "XTR") {
            throw new RuntimeException("Telegram Stars intent must use XTR currency");
        }

        $title = Str::limit((string) $intent->product->name, 32, "");
        $description = Str::limit(
            (string) ($intent->product->description ?: $intent->product->name),
            255,
            "",
        );

        return new PaymentInstruction(
            type: "telegram_invoice",
            title: $title,
            description: $description,
            payload: (string) $intent->payload,
            currency: "XTR",
            providerToken: "",
            prices: [[
                "label" => $title,
                "amount" => (int) $intent->amount_minor,
            ]],
            intentId: (int) $intent->id,
        );
    }
}
