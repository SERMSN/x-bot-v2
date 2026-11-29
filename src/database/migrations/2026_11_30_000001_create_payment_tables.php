<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("payment_customers", function (Blueprint $table) {
            $table->id();
            $table->string("customer_key", 191)->unique();
            $table->string("display_name")->nullable();
            $table->string("email")->nullable();
            $table->string("phone")->nullable();
            $table->json("meta")->nullable();
            $table->timestamps();
        });

        Schema::create("payment_products", function (Blueprint $table) {
            $table->id();
            $table->string("code", 128)->unique();
            $table->string("name");
            $table->text("description")->nullable();
            $table->string("type", 32)->default("one_time");
            $table->string("entitlement_type", 64);
            $table->unsignedInteger("entitlement_quantity")->default(1);
            $table->unsignedInteger("entitlement_duration_days")->nullable();
            $table->boolean("is_active")->default(true);
            $table->json("meta")->nullable();
            $table->timestamps();

            $table->index(["entitlement_type", "is_active"]);
        });

        Schema::create("payment_prices", function (Blueprint $table) {
            $table->id();
            $table->foreignId("payment_product_id")
                ->constrained("payment_products")
                ->cascadeOnDelete();
            $table->string("provider", 64);
            $table->string("currency", 3);
            $table->unsignedBigInteger("amount_minor");
            $table->boolean("is_active")->default(true);
            $table->json("meta")->nullable();
            $table->timestamps();

            $table->unique(
                ["payment_product_id", "provider", "currency"],
                "payment_price_product_provider_currency_unique",
            );
        });

        Schema::create("payment_provider_accounts", function (Blueprint $table) {
            $table->id();
            $table->string("provider", 64);
            $table->string("name");
            $table->string("owner_key", 191)->nullable();
            $table->text("credentials")->nullable();
            $table->boolean("is_active")->default(true);
            $table->json("meta")->nullable();
            $table->timestamps();

            $table->index(["provider", "owner_key"]);
        });

        Schema::create("payment_intents", function (Blueprint $table) {
            $table->id();
            $table->uuid("uuid")->unique();
            $table->foreignId("payment_customer_id")
                ->constrained("payment_customers")
                ->cascadeOnDelete();
            $table->foreignId("payment_product_id")
                ->constrained("payment_products")
                ->restrictOnDelete();
            $table->foreignId("payment_price_id")
                ->constrained("payment_prices")
                ->restrictOnDelete();
            $table->string("provider", 64);
            $table->foreignId("payment_provider_account_id")
                ->nullable()
                ->constrained("payment_provider_accounts")
                ->nullOnDelete();
            $table->string("status", 32)->default("pending");
            $table->unsignedBigInteger("amount_minor");
            $table->string("currency", 3);
            $table->string("provider_payment_id")->nullable()->unique();
            $table->string("provider_charge_id")->nullable()->unique();
            $table->string("idempotency_key", 191)->unique();
            $table->string("payload", 128)->unique();
            $table->json("meta")->nullable();
            $table->timestamp("paid_at")->nullable();
            $table->timestamp("expires_at")->nullable();
            $table->timestamps();

            $table->index(["status", "created_at"]);
            $table->index(["payment_customer_id", "status"]);
        });

        Schema::create("payment_events", function (Blueprint $table) {
            $table->id();
            $table->string("provider", 64);
            $table->string("external_event_id", 191);
            $table->string("event_type", 64);
            $table->json("payload")->nullable();
            $table->timestamp("processed_at")->nullable();
            $table->timestamps();

            $table->unique(
                ["provider", "external_event_id"],
                "payment_event_provider_external_unique",
            );
        });

        Schema::create("payment_entitlements", function (Blueprint $table) {
            $table->id();
            $table->foreignId("payment_customer_id")
                ->constrained("payment_customers")
                ->cascadeOnDelete();
            $table->foreignId("payment_product_id")
                ->nullable()
                ->constrained("payment_products")
                ->nullOnDelete();
            $table->foreignId("payment_intent_id")
                ->nullable()
                ->constrained("payment_intents")
                ->nullOnDelete();
            $table->string("type", 64);
            $table->unsignedInteger("quantity_total");
            $table->unsignedInteger("quantity_used")->default(0);
            $table->timestamp("starts_at")->nullable();
            $table->timestamp("expires_at")->nullable();
            $table->string("status", 32)->default("active");
            $table->json("meta")->nullable();
            $table->timestamps();

            $table->index(
                ["payment_customer_id", "type", "status"],
                "payment_entitlement_customer_type_status_idx",
            );
            $table->index("expires_at");
        });

        Schema::create("payment_entitlement_ledger", function (Blueprint $table) {
            $table->id();
            $table->foreignId("payment_entitlement_id")
                ->constrained("payment_entitlements")
                ->cascadeOnDelete();
            $table->foreignId("payment_intent_id")
                ->nullable()
                ->constrained("payment_intents")
                ->nullOnDelete();
            $table->string("entry_type", 32);
            $table->integer("quantity");
            $table->string("reference", 191)->nullable();
            $table->string("idempotency_key", 191)->unique();
            $table->json("meta")->nullable();
            $table->timestamps();
        });

        Schema::create("payment_outbox", function (Blueprint $table) {
            $table->id();
            $table->string("event_type", 64);
            $table->json("payload");
            $table->string("status", 32)->default("pending");
            $table->unsignedInteger("attempts")->default(0);
            $table->timestamp("available_at")->nullable();
            $table->timestamp("processed_at")->nullable();
            $table->timestamps();

            $table->index(["status", "available_at"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("payment_outbox");
        Schema::dropIfExists("payment_entitlement_ledger");
        Schema::dropIfExists("payment_entitlements");
        Schema::dropIfExists("payment_events");
        Schema::dropIfExists("payment_intents");
        Schema::dropIfExists("payment_provider_accounts");
        Schema::dropIfExists("payment_prices");
        Schema::dropIfExists("payment_products");
        Schema::dropIfExists("payment_customers");
    }
};
