<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentProduct extends Model
{
    protected $table = "payment_products";

    protected $fillable = [
        "code",
        "name",
        "description",
        "type",
        "entitlement_type",
        "entitlement_quantity",
        "entitlement_duration_days",
        "is_active",
        "meta",
    ];

    protected $casts = [
        "entitlement_quantity" => "integer",
        "entitlement_duration_days" => "integer",
        "is_active" => "boolean",
        "meta" => "array",
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(PaymentPrice::class, "payment_product_id");
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where("is_active", true);
    }
}
