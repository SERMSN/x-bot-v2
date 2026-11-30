<?php

namespace Tests\Feature;

use App\Models\PaymentPrice;
use App\Models\PaymentProduct;
use Database\Seeders\PaymentCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_payment_catalog(): void
    {
        $this->seed(PaymentCatalogSeeder::class);

        $this->assertSame(11, PaymentProduct::query()->count());
        $this->assertSame(11, PaymentPrice::query()->count());
        $this->assertDatabaseHas("payment_products", [
            "code" => "vin.reports.10",
            "entitlement_type" => "vin_report",
            "entitlement_quantity" => 10,
        ]);
        $this->assertDatabaseHas("payment_prices", [
            "provider" => "telegram_stars",
            "currency" => "XTR",
        ]);
        $this->assertDatabaseHas("payment_products", [
            "code" => "psychologist.messages.100",
            "entitlement_type" => "psychologist_message",
            "entitlement_quantity" => 100,
        ]);
        $this->assertDatabaseHas("payment_products", [
            "code" => "divination.generations.100",
            "entitlement_type" => "divination_generation",
            "entitlement_quantity" => 100,
        ]);
        $this->assertDatabaseHas("payment_products", [
            "code" => "psychologist.messages.500",
            "entitlement_type" => "psychologist_message",
            "entitlement_quantity" => 500,
        ]);
    }
}
