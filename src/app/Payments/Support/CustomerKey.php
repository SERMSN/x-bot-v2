<?php

namespace App\Payments\Support;

class CustomerKey
{
    public static function telegram(int|string $botId, int|string $chatId): string
    {
        return "telegram:bot:{$botId}:chat:{$chatId}";
    }
}
