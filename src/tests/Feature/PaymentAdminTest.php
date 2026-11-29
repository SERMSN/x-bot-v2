<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_admin_pages_render(): void
    {
        config(["app.env" => "local"]);
        $user = User::factory()->create();

        foreach ([
            "/admin/payment-products",
            "/admin/payment-prices",
            "/admin/payment-provider-accounts",
            "/admin/payment-intents",
            "/admin/payment-events",
            "/admin/payment-outbox",
        ] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }
}
