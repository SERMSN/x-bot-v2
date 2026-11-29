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

    public function test_it_creates_vin_stars_catalog(): void
    {
        $this->seed(PaymentCatalogSeeder::class);

        $this->assertSame(5, PaymentProduct::query()->count());
        $this->assertSame(5, PaymentPrice::query()->count());
        $this->assertDatabaseHas("payment_products", [
            "code" => "vin.reports.10",
            "entitlement_type" => "vin_report",
            "entitlement_quantity" => 10,
        ]);
        $this->assertDatabaseHas("payment_prices", [
            "provider" => "telegram_stars",
            "currency" => "XTR",
        ]);
    }
}
