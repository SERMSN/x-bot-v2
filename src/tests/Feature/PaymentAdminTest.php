<?php

namespace Tests\Feature;

use App\Filament\Resources\PaymentBalances\Pages\ListPaymentBalances;
use App\Models\PaymentCustomer;
use App\Models\PaymentEntitlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_admin_pages_render(): void
    {
        config(["app.env" => "local"]);
        $user = User::factory()->create();

        foreach ([
            "/admin/payment-balances",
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

    public function test_admin_can_credit_a_customer_balance_manually(): void
    {
        config(["app.env" => "local"]);
        $user = User::factory()->create();
        $customer = PaymentCustomer::query()->create([
            "customer_key" => "telegram:bot:1:chat:9009",
        ]);

        $this->actingAs($user);

        Livewire::test(ListPaymentBalances::class)
            ->callTableAction("credit", $customer, data: [
                "entitlement_type" => "vin_report",
                "quantity" => 3,
                "comment" => "manual test",
            ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas("payment_entitlements", [
            "payment_customer_id" => $customer->id,
            "type" => "vin_report",
            "quantity_total" => 3,
        ]);
    }
}
