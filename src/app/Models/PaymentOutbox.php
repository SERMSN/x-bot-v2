<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentOutbox extends Model
{
    protected $table = "payment_outbox";

    protected $fillable = [
        "event_type",
        "payload",
        "status",
        "attempts",
        "available_at",
        "processed_at",
    ];

    protected $casts = [
        "payload" => "array",
        "attempts" => "integer",
        "available_at" => "datetime",
        "processed_at" => "datetime",
    ];
}
