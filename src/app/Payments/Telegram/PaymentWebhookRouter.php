<?php

namespace App\Payments\Telegram;

use App\Models\TelegraphChat;
use App\Payments\Services\PaymentService;
use DefStudio\Telegraph\DTO\PreCheckoutQuery;
use DefStudio\Telegraph\DTO\SuccessfulPayment;
use DefStudio\Telegraph\Models\TelegraphBot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentWebhookRouter
{
    public function __construct(private readonly PaymentService $payments) {}

    public function handles(Request $request): bool
    {
        return $request->has("pre_checkout_query")
            || $request->input("message.successful_payment") !== null;
    }

    public function handle(Request $request, TelegraphBot $bot): void
    {
        if ($request->has("pre_checkout_query")) {
            $this->handlePreCheckout($request, $bot);
            return;
        }

        $this->handleSuccessfulPayment($request, $bot);
    }

    private function handlePreCheckout(Request $request, TelegraphBot $bot): void
    {
        $query = null;

        try {
            $query = PreCheckoutQuery::fromArray(
                (array) $request->input("pre_checkout_query"),
            );
            $validation = $this->payments->validatePreCheckout($query);

            $bot->answerPreCheckoutQuery(
                $query->id(),
                (bool) $validation["valid"],
                $validation["valid"] ? null : ($validation["error"] ?? "Платёж отклонён."),
            )->send();
        } catch (Throwable $e) {
            Log::warning("Payment pre-checkout failed", [
                "error_class" => $e::class,
            ]);

            if ($query !== null) {
                rescue(fn () => $bot->answerPreCheckoutQuery(
                    $query->id(),
                    false,
                    "Не удалось проверить платёж. Попробуйте ещё раз.",
                )->send(), report: false);
            }
        }
    }

    private function handleSuccessfulPayment(Request $request, TelegraphBot $bot): void
    {
        try {
            $payment = SuccessfulPayment::fromArray(
                (array) $request->input("message.successful_payment"),
            );
            $telegramChatId = (string) $request->input("message.chat.id", "");

            if ($telegramChatId === "") {
                throw new \RuntimeException("Payment chat id is missing");
            }

            $result = $this->payments->confirmTelegramPayment($payment, $telegramChatId);

            $text = $result->alreadyProcessed
                ? "✅ Платёж уже был обработан.\n\nБаланс: {$result->balance}."
                : "✅ Оплата получена.\n\n"
                    . "Пакет: {$result->product->name}\n"
                    . "Начислено: {$result->entitlement->quantity_total}\n"
                    . "Баланс: {$result->balance}.";

            $chat = TelegraphChat::query()
                ->where("telegraph_bot_id", (int) $bot->id)
                ->where("chat_id", $telegramChatId)
                ->first();

            $chat?->message($text)->send();
        } catch (Throwable $e) {
            Log::error("Payment successful update failed", [
                "error_class" => $e::class,
            ]);

            // Let Telegram retry the update: the payment transaction is atomic,
            // and PaymentService treats a repeated successful_payment as idempotent.
            throw $e;
        }
    }
}
