<?php

namespace App\Console\Commands;

use App\Models\PaymentOutbox;
use App\Payments\Events\PaymentSucceeded;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessPaymentOutbox extends Command
{
    protected $signature = "payments:process-outbox {--limit=100}";

    protected $description = "Process pending payment outbox events";

    public function handle(): int
    {
        $limit = max(1, (int) $this->option("limit"));

        $events = PaymentOutbox::query()
            ->where("status", "pending")
            ->where(function ($query) {
                $query->whereNull("available_at")
                    ->orWhere("available_at", "<=", now());
            })
            ->orderBy("id")
            ->limit($limit)
            ->get();

        foreach ($events as $event) {
            try {
                event(new PaymentSucceeded($event));

                $event->status = "processed";
                $event->processed_at = now();
                $event->save();
            } catch (Throwable $e) {
                $event->attempts += 1;
                $event->status = $event->attempts >= 5 ? "failed" : "pending";
                $event->available_at = now()->addMinutes(min(60, 2 ** $event->attempts));
                $event->save();

                Log::warning("Payment outbox processing failed", [
                    "outbox_id" => $event->id,
                    "error_class" => $e::class,
                ]);
            }
        }

        return self::SUCCESS;
    }
}
