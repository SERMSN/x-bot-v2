<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentEntitlement extends Model
{
    protected $table = "payment_entitlements";

    protected $fillable = [
        "payment_customer_id",
        "payment_product_id",
        "payment_intent_id",
        "type",
        "quantity_total",
        "quantity_used",
        "starts_at",
        "expires_at",
        "status",
        "meta",
    ];

    protected $casts = [
        "quantity_total" => "integer",
        "quantity_used" => "integer",
        "starts_at" => "datetime",
        "expires_at" => "datetime",
        "meta" => "array",
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PaymentCustomer::class, "payment_customer_id");
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PaymentProduct::class, "payment_product_id");
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class, "payment_intent_id");
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(PaymentEntitlementLedger::class, "payment_entitlement_id");
    }

    public function remaining(): int
    {
        return max(0, $this->quantity_total - $this->quantity_used);
    }
}
