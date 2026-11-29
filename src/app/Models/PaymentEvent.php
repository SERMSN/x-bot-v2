<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    protected $table = "payment_events";

    protected $fillable = [
        "provider",
        "external_event_id",
        "event_type",
        "payload",
        "processed_at",
    ];

    protected $casts = [
        "payload" => "array",
        "processed_at" => "datetime",
    ];
}
