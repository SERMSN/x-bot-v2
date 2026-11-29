<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentPrice extends Model
{
    protected $table = "payment_prices";

    protected $fillable = [
        "payment_product_id",
        "provider",
        "currency",
        "amount_minor",
        "is_active",
        "meta",
    ];

    protected $casts = [
        "amount_minor" => "integer",
        "is_active" => "boolean",
        "meta" => "array",
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(PaymentProduct::class, "payment_product_id");
    }
}
