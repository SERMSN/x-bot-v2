<?php

namespace Database\Seeders;

use App\Models\PaymentPrice;
use App\Models\PaymentProduct;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class PaymentCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $prefix = (string) config("payments.vin.product_prefix", "vin.reports.");
        $rate = max(0.01, (float) config("payments.vin.stars_rub_rate", 1.5));

        $plans = SubscriptionPlan::query()->active()->get();

        if ($plans->isEmpty()) {
            $plans = collect([
                (object) ["id" => null, "report_count" => 1, "price_rub" => 100, "name" => "1 отчёт"],
                (object) ["id" => null, "report_count" => 5, "price_rub" => 450, "name" => "5 отчётов"],
                (object) ["id" => null, "report_count" => 10, "price_rub" => 850, "name" => "10 отчётов"],
                (object) ["id" => null, "report_count" => 20, "price_rub" => 1600, "name" => "20 отчётов"],
                (object) ["id" => null, "report_count" => 50, "price_rub" => 3500, "name" => "50 отчётов"],
            ]);
        }

        $this->seedPsychologistProducts();
        $this->seedDivinationProducts();

        foreach ($plans as $plan) {
            $count = max(1, (int) $plan->report_count);
            $product = PaymentProduct::query()->updateOrCreate(
                ["code" => $prefix . $count],
                [
                    "name" => $plan->name ?: "{$count} отчётов",
                    "description" => "Пакет полных VIN-отчётов: {$count} шт.",
                    "type" => "one_time",
                    "entitlement_type" => (string) config(
                        "payments.vin.entitlement_type",
                        "vin_report",
                    ),
                    "entitlement_quantity" => $count,
                    "entitlement_duration_days" => null,
                    "is_active" => true,
                    "meta" => [
                        "source" => "subscription_plans",
                        "legacy_plan_id" => $plan->id,
                    ],
                ],
            );

            $stars = max(1, (int) ceil(((float) $plan->price_rub) / $rate));

            PaymentPrice::query()->updateOrCreate(
                [
                    "payment_product_id" => $product->id,
                    "provider" => "telegram_stars",
                    "currency" => "XTR",
                ],
                [
                    "amount_minor" => $stars,
                    "is_active" => true,
                    "meta" => [
                        "source" => "subscription_plans",
                        "legacy_price_rub" => (float) $plan->price_rub,
                        "stars_rub_rate" => $rate,
                    ],
                ],
            );
        }
    }
    private function seedDivinationProducts(): void
    {
        $products = [
            ["quantity" => 5, "stars" => 5],
            ["quantity" => 20, "stars" => 15],
            ["quantity" => 50, "stars" => 40],
            ["quantity" => 100, "stars" => 75],
        ];

        foreach ($products as $item) {
            $product = PaymentProduct::query()->updateOrCreate(
                ["code" => "divination.generations.{$item["quantity"]}"],
                [
                    "name" => "{$item["quantity"]} генераций",
                    "description" => "Пакет из {$item["quantity"]} предсказаний для «Оракула».",
                    "type" => "credit_pack",
                    "entitlement_type" => (string) config(
                        "payments.divination.entitlement_type",
                        "divination_generation",
                    ),
                    "entitlement_quantity" => $item["quantity"],
                    "entitlement_duration_days" => null,
                    "is_active" => true,
                    "meta" => ["source" => "divination_catalog"],
                ],
            );

            PaymentPrice::query()->updateOrCreate(
                [
                    "payment_product_id" => $product->id,
                    "provider" => "telegram_stars",
                    "currency" => "XTR",
                ],
                [
                    "amount_minor" => $item["stars"],
                    "is_active" => true,
                    "meta" => ["source" => "divination_catalog"],
                ],
            );
        }
    }

    private function seedPsychologistProducts(): void
    {
        $products = [
            [
                "code" => "psychologist.messages.100",
                "name" => "100 сообщений",
                "description" => "Пакет из 100 сообщений для разговора с «Тихо».",
                "quantity" => 100,
                "stars" => 250,
            ],
            [
                "code" => "psychologist.messages.500",
                "name" => "500 сообщений",
                "description" => "Пакет из 500 сообщений для разговора с «Тихо».",
                "quantity" => 500,
                "stars" => 990,
            ],
        ];

        foreach ($products as $item) {
            $product = PaymentProduct::query()->updateOrCreate(
                ["code" => $item["code"]],
                [
                    "name" => $item["name"],
                    "description" => $item["description"],
                    "type" => "credit_pack",
                    "entitlement_type" => (string) config(
                        "payments.psychologist.entitlement_type",
                        "psychologist_message",
                    ),
                    "entitlement_quantity" => $item["quantity"],
                    "entitlement_duration_days" => null,
                    "is_active" => true,
                    "meta" => ["source" => "psychologist_catalog"],
                ],
            );

            PaymentPrice::query()->updateOrCreate(
                [
                    "payment_product_id" => $product->id,
                    "provider" => "telegram_stars",
                    "currency" => "XTR",
                ],
                [
                    "amount_minor" => $item["stars"],
                    "is_active" => true,
                    "meta" => ["source" => "psychologist_catalog"],
                ],
            );
        }
    }

}
