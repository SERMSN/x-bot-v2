<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentEntitlementLedger extends Model
{
    protected $table = "payment_entitlement_ledger";

    protected $fillable = [
        "payment_entitlement_id",
        "payment_intent_id",
        "entry_type",
        "quantity",
        "reference",
        "idempotency_key",
        "meta",
    ];

    protected $casts = [
        "quantity" => "integer",
        "meta" => "array",
    ];

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(PaymentEntitlement::class, "payment_entitlement_id");
    }
}
