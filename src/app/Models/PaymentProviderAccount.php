<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentProviderAccount extends Model
{
    protected $table = "payment_provider_accounts";

    protected $fillable = [
        "provider",
        "name",
        "owner_key",
        "credentials",
        "is_active",
        "meta",
    ];

    protected $casts = [
        "credentials" => "encrypted:array",
        "is_active" => "boolean",
        "meta" => "array",
    ];
}
