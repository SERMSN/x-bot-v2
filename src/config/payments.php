<?php

return [
    "default_provider" => env("PAYMENTS_DEFAULT_PROVIDER", "telegram_stars"),

    "providers" => [
        "telegram_stars" => [
            "enabled" => env("PAYMENTS_STARS_ENABLED", true),
            "currency" => "XTR",
            "provider_token" => "",
        ],
    ],

    "vin" => [
        "product_prefix" => env("PAYMENTS_VIN_PRODUCT_PREFIX", "vin.reports."),
        "entitlement_type" => "vin_report",
        "stars_rub_rate" => (float) env("PAYMENTS_STARS_RUB_RATE", 1.5),
    ],

    "divination" => [
        "product_prefix" => env(
            "PAYMENTS_DIVINATION_PRODUCT_PREFIX",
            "divination.generations.",
        ),
        "entitlement_type" => "divination_generation",
        "welcome_generations" => (int) env(
            "PAYMENTS_DIVINATION_WELCOME_GENERATIONS",
            5,
        ),
    ],

    "psychologist" => [
        "product_prefix" => env(
            "PAYMENTS_PSYCHOLOGIST_PRODUCT_PREFIX",
            "psychologist.messages.",
        ),
        "entitlement_type" => "psychologist_message",
        "welcome_messages" => (int) env(
            "PAYMENTS_PSYCHOLOGIST_WELCOME_MESSAGES",
            5,
        ),
    ],

    "entitlement_labels" => [
        "vin_report" => "VIN-отчёты",
        "psychologist_message" => "Сообщения «Тихо»",
        "divination_generation" => "Генерации «Оракул»",
    ],

    "legacy" => [
        "import_vin_balances" => env("PAYMENTS_IMPORT_VIN_BALANCES", true),
    ],

    "outbox" => [
        "enabled" => env("PAYMENTS_OUTBOX_ENABLED", true),
    ],
];
