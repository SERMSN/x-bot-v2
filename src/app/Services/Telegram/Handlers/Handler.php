<?php

namespace App\Services\Telegram\Handlers;

use DefStudio\Telegraph\Handlers\EmptyWebhookHandler;
use DefStudio\Telegraph\Handlers\WebhookHandler;
use DefStudio\Telegraph\Models\TelegraphBot;
use App\Payments\Telegram\PaymentWebhookRouter;
use Illuminate\Http\Request;

class Handler extends WebhookHandler
{
    protected array $defaultHandlers = [
        "weather" => WeatherBotHandler::class,
        "vin" => VinBotHandler::class,
        "divination" => DivinationBotHandler::class,
        "psychologist" => PsychologistBotHandler::class,
    ];

    public function handle(Request $request, TelegraphBot $bot): void
    {
        $paymentRouter = app(PaymentWebhookRouter::class);

        if ($paymentRouter->handles($request)) {
            $paymentRouter->handle($request, $bot);
            return;
        }

        $handler = $this->getHandler($bot->handler_class);
        $handlerInstance = app()->make($handler);
        $handlerInstance->handle($request, $bot);
    }

    protected function getHandler(?string $botName): string
    {
        if (!$botName) {
            return EmptyWebhookHandler::class;
        }

        $handlers = config("bots.handlers", $this->defaultHandlers);
        if (!is_array($handlers) || $handlers === []) {
            $handlers = $this->defaultHandlers;
        }

        return $handlers[$botName] ?? EmptyWebhookHandler::class;
    }
}
