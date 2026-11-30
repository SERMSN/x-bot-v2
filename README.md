# X-Bot v2

Платформа для нескольких Telegram-ботов на Laravel 12, Filament 4 и DefStudio Telegraph. Проект объединяет админ-панель, публичную витрину ботов и единый webhook-роут для обработки Telegram-обновлений.

## Что есть в проекте
- погодный бот с погодой по городу и геолокации;
- VIN-бот с декодированием VIN через внешний API;
- бот-предсказатель;
- бот психологической поддержки «Тихо» (отдельный handler, память и приватные логи);
- админ-панель Filament для управления ботами, чатами, настройками и логами;
- универсальные тарифы подписок для ботов с ценой в рублях;
- отдельный модуль платежей с Telegram Stars, entitlement ledger и админкой;
- логирование технических событий в БД; для бота «Тихо» без текста переписки;
- планировщик погодных уведомлений;
- Docker Compose для локального запуска;
- GitHub Actions workflow для инкрементального деплоя.

## Стек
- PHP 8.2+
- Laravel 12
- Filament 4.x
- DefStudio Telegraph `^1.66`
- Vite 7
- Tailwind CSS 4
- MySQL 8.4 или SQLite

## Структура
```text
x-bot-v2/
├── src/                   # Laravel приложение
├── docs/                  # Документация
├── scripts/               # Скрипты деплоя
├── .docker/               # Docker окружение
├── .github/workflows/     # CI/CD
├── docker-compose.yml
└── README.md
```

## Быстрый старт без Docker
```bash
cd src
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

После этого запустите разработку:

```bash
composer run dev
```

Команда поднимает:
- `php artisan serve`
- `php artisan queue:listen --tries=1`
- `php artisan pail --timeout=0`
- `npm run dev`

## Быстрый старт через Docker
```bash
docker-compose up -d
docker-compose exec php composer install
docker-compose exec php npm install
docker-compose exec php cp .env.example .env
docker-compose exec php php artisan key:generate
docker-compose exec php php artisan migrate
```

Сервисы:
- приложение: `http://localhost`
- phpMyAdmin: `http://localhost:8080`

## Основные маршруты
- `/` — публичная панель Filament
- `/admin` — админ-панель Filament
- `/telegram/{token}` — webhook Telegram
- `/up` — health-check

## Конфигурация
Базовые настройки берутся из `src/.env`. В `.env.example` уже есть:
- подключение к БД;
- database-драйверы для cache, queue и session;
- TTL и timeout-настройки Telegram/weather/VIN интеграций.

Важно понимать разделение настроек:

### Через `.env`
- `APP_*`
- `DB_*`
- `TELEGRAPH_*`
- `TELEGRAM_WEBHOOK_DEDUP_TTL_MINUTES`
- `WEATHER_*`
- `VIN_*`
- `DEEPSEEK_API_KEY` (или ключ в `bot_settings`, см. ниже)
- `DEEPSEEK_*`, `VIN_VISION_*`
- `PSYCHOLOGIST_DEEPSEEK_API_KEY` и `PSYCHOLOGIST_*`
- `PAYMENTS_*`

### Через таблицу `bot_settings`
Настройки задаются отдельно для каждого бота в админке:
- `OPENWEATHER_API_KEY`
- `OPENWEATHER_API_URL`
- `WEATHER_NOTIFICATION_RUN_INTERVAL_MINUTES`
- `VIN_API_BASE_URL`
- `VIN_API_KEY`
- `VIN_API_SECRET_KEY`
- `DEEPSEEK_API_KEY` — ключ DeepSeek Vision для распознавания VIN по фото (если не задан в `.env`)

### Через таблицу `app_settings`
Глобальные настройки интерфейса:
- цвет `primary` для `/admin` и `/`
- верхнее или левое меню для каждой панели

## Модели и ресурсы

### Основные модели
- `App\Models\TelegramBot`
- `App\Models\TelegraphChat`
- `App\Models\BotSetting`
- `App\Models\AppSetting`
- `App\Models\ChatLog`
- `App\Models\SubscriptionPlan`
- `App\Models\User`

### Filament ресурсы
- `TelegramBotResource`
- `TelegraphChatResource`
- `BotSettingResource`
- `SubscriptionPlanResource`
- `AppSettingResource`
- `ChatLogResource`

## Боты

### Weather bot
Возможности:
- `/start`, `/help`, `/weather`, `/setting`, `/subscription`
- погода по городу;
- погода по геолокации;
- сохраненный город;
- краткий и подробный формат ответа;
- `metric` и `imperial`;
- ежедневные уведомления;
- автосохранение города после локации.

Зависимости:
- `OPENWEATHER_API_KEY`
- `OPENWEATHER_API_URL`

### VIN bot
Возможности:
- `/start`, `/help`, `/vin`
- проверка структуры VIN;
- запрос к Vincario VIN Decode API;
- бесплатный режим показывает только `VIN`, `Марка`, `Модель`, `Год модели`;
- полный отчет доступен по счетчику полных отчетов на чат;
- пакеты отчетов и пополнение баланса доступны через Mini App.
- VIN можно отправить текстом или фотографией;
- фото распознается через DeepSeek Vision: модель возвращает VIN, уверенность и альтернативные варианты;
- перед проверкой VIN обязательно подтверждается пользователем, даже если уверенность высокая;
- при низкой уверенности бот просит проверить символы или прислать более четкое фото.

Зависимости:
- `VIN_API_BASE_URL`, например `https://api.vincario.com/3.2`
- `VIN_API_KEY`
- `VIN_API_SECRET_KEY`
- `DEEPSEEK_API_KEY` — ключ DeepSeek Vision; можно задать в `.env` или в `bot_settings` для конкретного бота;
- `DEEPSEEK_VISION_MODEL` — по умолчанию `deepseek-flash`;
- `VIN_VISION_*` — таймауты, лимит размера фото и порог уверенности.

### Psychologist bot «Тихо»
Возможности:
- `/start`, `/help`, `/reset`, `/forget`, `/mood`, `/exercise`, `/summary`, `/settings`;
- свободный текстовый разговор с психологом-консультантом;
- краткая память между сессиями в виде резюме, а не переписки;
- дневник настроения 1–10;
- упражнения: дыхание, заземление, разбор мысли;
- подтверждение «Забыть переписку»;
- кризисный сценарий с 112/103.

Приватность:
- тексты переписки не пишутся в `chat_logs`;
- в технических логах только длина сообщения, intent, safety-флаг и токены;
- краткое резюме памяти шифруется;
- временный контекст диалога хранится в кэше в зашифрованном виде с TTL и удаляется по `/forget`.

Зависимости:
- `PSYCHOLOGIST_DEEPSEEK_API_KEY` — отдельный ключ DeepSeek для этого бота;
- `PSYCHOLOGIST_DEEPSEEK_MODEL` — по умолчанию `deepseek-flash`;
- `PSYCHOLOGIST_*` — таймауты, лимиты контекста и порог суммаризации.

### Payments module
Отдельный модуль для оплаты в ботах:
- `payment_customers`, `payment_products`, `payment_prices`;
- `payment_intents`, `payment_events`;
- `payment_entitlements` + `payment_entitlement_ledger`;
- `payment_outbox`;
- Telegram Stars adapter;
- админка `/admin` → «Платежи», включая «Балансы клиентов» с ручным начислением; старые «Подписки» скрыты из меню, но сохранены для истории.

VIN-бот использует модуль для пакетов отчётов, бот «Тихо» — для пакетов 100 и 500 сообщений, «Оракул» — для пакетов 5/20/50/100 генераций. Mini App-покупка VIN отключена: оплата идёт нативным Telegram-инвойсом в Stars. Психолог списывает одно сообщение только после успешного AI-ответа; кризисные сценарии и упражнения бесплатны. Новому клиенту при первом согласии начисляется 5 пробных сообщений.

Подробнее: [docs/payments-module.md](docs/payments-module.md).

### Divination bot
Возможности:
- `/start`, `/help`, `/predict`, `/card`
- случайные короткие предсказания через inline-кнопки;
- случайная карта предсказания с локальным изображением, названием, значением и описанием;
- переход из обычного предсказания к карте;
- переход из карты к текстовому предсказанию отправляет новое сообщение, потому что карточный ответ является фото-сообщением.

Ресурсы карт:
- изображения карт хранятся локально в `src/public/divination/cards/`;
- путь `local_image` в коде задается относительно Laravel `public/`, например `divination/cards/sun.jpg`.
- сценарий карты предполагает обязательное наличие изображения для каждой карты в локальном каталоге.
- если на сервере публичная директория отделена от Laravel-кода, задайте `PUBLIC_ASSETS_PATH`, например `/var/www/x-bot.su/public_html`; пустое значение использовать нельзя.
- при раздельном деплое код может лежать в `src`, а изображения карт в `public_html/divination/cards`.

## Планировщик
В `src/routes/console.php` настроена задача:

```php
Schedule::command(SendWeatherNotificationsCommand::class)->everyMinute();
```

Для production нужен работающий scheduler Laravel:

```bash
php artisan schedule:work
```

или cron с `php artisan schedule:run`.

## Тесты
Есть тесты для VIN-распознавания, психологического бота, приватности логов и сервисов:

```bash
cd src
php artisan test
```

Часть старых тестов Mini App может быть устаревшей — проверяйте вывод.

## Docker Compose
В `docker-compose.yml` описаны:
- `nginx`
- `php`
- `mysql`
- `phpmyadmin`

По умолчанию MySQL создается с БД `xbotv2`.

## Деплой
В репозитории есть два направления:
- `.github/workflows/deploy.yml` — инкрементальная выгрузка измененных файлов по SSH/rsync;
- `scripts/deploy.sh` — отдельный release-based deploy script.

Дополнительная инструкция:
- [docs/deploy-server-checklist.md](docs/deploy-server-checklist.md)

Замечание: в текущем workflow деплой настроен на ветку `master`, а в чеклисте указана `main`. Перед реальным использованием это нужно привести к одному варианту.

## Полезные команды
```bash
cd src
php artisan migrate
php artisan optimize:clear
php artisan config:cache
php artisan route:list
php artisan about
php artisan weather:send-notifications
php artisan test
```

## Что важно помнить
- боты не настраиваются через `TELEGRAPH_BOT_TOKEN` в `.env`, они хранятся в таблице `telegraph_bots`;
- выбор обработчика идет по полю `handler_class` и ключам из `config/bots.php`;
- webhook защищается секретом `TELEGRAPH_WEBHOOK_SECRET`, если он задан;
- входящие и исходящие события сохраняются в `chat_logs`;
- для `/telegram/*` отключена CSRF-проверка;
- проект уже использует публичную Filament main-панель, а не только статический лендинг.
