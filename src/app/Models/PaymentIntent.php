<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentIntent extends Model
{
    protected $table = "payment_intents";

    protected $fillable = [
        "uuid",
        "payment_customer_id",
        "payment_product_id",
        "payment_price_id",
        "provider",
        "payment_provider_account_id",
        "status",
        "amount_minor",
        "currency",
        "provider_payment_id",
        "provider_charge_id",
        "idempotency_key",
        "payload",
        "meta",
        "paid_at",
        "expires_at",
    ];

    protected $casts = [
        "amount_minor" => "integer",
        "meta" => "array",
        "paid_at" => "datetime",
        "expires_at" => "datetime",
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PaymentCustomer::class, "payment_customer_id");
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PaymentProduct::class, "payment_product_id");
    }

    public function price(): BelongsTo
    {
        return $this->belongsTo(PaymentPrice::class, "payment_price_id");
    }

    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentProviderAccount::class, "payment_provider_account_id");
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(PaymentEntitlement::class, "payment_intent_id");
    }
}
