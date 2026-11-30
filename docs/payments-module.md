# Payments module

Универсальный платёжный модуль для нескольких ботов. Ядро не зависит от Telegram и Telegraph: бот передаёт `customer_key`, `product_code` и получает инструкцию оплаты. Telegram-специфика находится в адаптере `App\Payments\Telegram`.

## Таблицы

- `payment_customers` — клиент по строковому `customer_key`.
- `payment_products` — продукты и entitlement-параметры.
- `payment_prices` — цены по провайдеру/валюте.
- `payment_provider_accounts` — credentials провайдеров (зашифрованы).
- `payment_intents` — счета и статусы.
- `payment_events` — события провайдера, защита от повторов.
- `payment_entitlements` — выданные пакеты/доступы.
- `payment_entitlement_ledger` — журнал начислений и списаний.
- `payment_outbox` — события для надёжной доставки.

## Поток Telegram Stars

1. Бот показывает пакеты из `payment_products` + `payment_prices` (`provider=telegram_stars`).
2. `PaymentService::createIntent()` создаёт `payment_intents`.
3. Бот отправляет `sendInvoice` с `currency=XTR`, `provider_token=""`.
4. Telegram присылает `pre_checkout_query` → `PaymentService::validatePreCheckout()`.
5. Telegram присылает `successful_payment` → `PaymentService::confirmTelegramPayment()`.
6. В одной транзакции: платёж `paid`, `payment_events`, entitlement, ledger, outbox.
7. Пользователь получает сообщение о зачислении.

`PaymentWebhookRouter` перехватывает платёжные update в `Handler` до бизнес-обработчика бота. Поэтому новый бот получает поддержку платежей без копирования кода.

## VIN

- Продукты VIN: `vin.reports.1`, `vin.reports.5`, `vin.reports.10`, `vin.reports.20`, `vin.reports.50`;
- Продукты психолога: `psychologist.messages.100`, `psychologist.messages.500` (entitlement `psychologist_message`);
- Продукты «Оракула»: `divination.generations.5/20/50/100` (entitlement `divination_generation`).
- Старые `full_reports_remaining` лениво переносятся в entitlement при первом чтении баланса.
- `ReportBalanceService` и `VinSubscriptionService` читают единый баланс из entitlement ledger.
- Mini App-покупка отключена (`410`), оплата — в боте через Stars.
- Бот «Тихо» проверяет остаток `psychologist_message` перед каждым AI-ответом и списывает 1 сообщение после успешного ответа. Кризисные сценарии и упражнения не списывают сообщения.
- Новому клиенту при первом согласии начисляется 5 пробных сообщений (`PAYMENTS_PSYCHOLOGIST_WELCOME_MESSAGES`).
- «Оракул» при первом `/start`, `/help` или генерации начисляет 5 бесплатных генераций (`PAYMENTS_DIVINATION_WELCOME_GENERATIONS`). Одна генерация списывается за текст или карту; при нуле бот показывает пакеты.

## Админка

В `/admin` → «Платежи»:

- Продукты;
- Цены;
- Провайдеры;
- Платежи;
- События провайдера;
- Outbox.

В «Продуктах», «Ценах» и «Провайдерах» есть кнопка «Создать». Продукт и цена — отдельные сущности: сначала создаётся продукт, затем цена для `telegram_stars` / `XTR`.

Раздел «Балансы клиентов» показывает остатки по всем клиентам и ботам в одной колонке «Баланс». Типы выводятся построчно, например `VIN-отчёты: 10` и `Сообщения «Тихо»: 5`; новые типы не добавляют новые колонки. Подписи задаются в `config/payments.php` → `entitlement_labels`. У каждой строки есть действие «Начислить»: можно вручную выдать VIN-отчёты, сообщения психолога или другой entitlement без оплаты. Начисление пишется в ledger с `source=admin_manual`, `admin_id` и комментарием.

## Legacy-подписки

Старые разделы «Планы подписки» и «Транзакции подписок» скрыты из меню. Таблицы и прямые маршруты сохранены: они нужны для истории, Mini App и старого поля `full_reports_remaining`. Новые продажи идут только через «Платежи».

## Настройка

```bash
php artisan migrate --force
php artisan db:seed --class=PaymentCatalogSeeder --force
php artisan payments:process-outbox
```

`.env`:

```env
PAYMENTS_DEFAULT_PROVIDER=telegram_stars
PAYMENTS_STARS_ENABLED=true
PAYMENTS_STARS_RUB_RATE=1.5
```

Курс `PAYMENTS_STARS_RUB_RATE` используется только для стартового пересчёта существующих RUB-планов в Stars. Дальше цены редактируются в админке.
