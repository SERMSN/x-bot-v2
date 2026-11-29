<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentCustomer extends Model
{
    protected $table = "payment_customers";

    protected $fillable = ["customer_key", "display_name", "email", "phone", "meta"];

    protected $casts = ["meta" => "array"];

    public function intents(): HasMany
    {
        return $this->hasMany(PaymentIntent::class, "payment_customer_id");
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(PaymentEntitlement::class, "payment_customer_id");
    }
}
