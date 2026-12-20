<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotifier
{
    /**
     * Sends a fast, non-blocking-safe HTML notification to the Admin-configured Telegram group/channel.
     */
    public static function send(string $htmlMessage): bool
    {
        try {
            $settings = SiteSetting::current();
            $token = trim((string) ($settings->telegram_bot_token ?? ''));
            $chatId = trim((string) ($settings->telegram_chat_id ?? ''));

            if (! $settings->telegram_notify_enabled || $token === '' || $chatId === '') {
                return false;
            }

            $response = Http::timeout(3)
                ->connectTimeout(2)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $htmlMessage,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            return $response->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram notification failed: '.$e->getMessage());

            return false;
        }
    }

    public static function notifyDeposit($deposit, $user): void
    {
        $amt = ($deposit->currency ?? 'BDT') === 'USDT'
            ? '$'.number_format((float) $deposit->input_amount, 2).' USDT (≈ ৳'.number_format((float) $deposit->amount, 2).')'
            : '৳'.number_format((float) $deposit->amount, 2);

        $msg = "💰 <b>NEW DEPOSIT REQUEST</b>\n"
            ."Code: <code>{$deposit->deposit_code}</code>\n"
            ."User: <b>{$user->name}</b> ({$user->phone})\n"
            ."Method: {$deposit->payment_method_name}\n"
            ."Amount: <b>{$amt}</b>\n"
            ."Sender: <code>{$deposit->sender_number}</code>\n"
            ."TrxID: <code>{$deposit->transaction_id}</code>";

        self::send($msg);
    }

    public static function notifyWithdrawal($withdrawal, $user): void
    {
        $amt = ($withdrawal->currency ?? 'BDT') === 'USDT'
            ? '$'.number_format((float) $withdrawal->input_amount, 2).' USDT'
            : '৳'.number_format((float) $withdrawal->requested_amount, 2);

        $msg = "📤 <b>NEW WITHDRAWAL REQUEST</b>\n"
            ."Code: <code>{$withdrawal->withdrawal_code}</code>\n"
            ."User: <b>{$user->name}</b> ({$user->phone})\n"
            ."Method: {$withdrawal->payment_method_name}\n"
            ."Requested: <b>{$amt}</b>\n"
            ."Commission: {$withdrawal->commission_percent}%\n"
            ."Account: <code>{$withdrawal->account_number}</code>";

        self::send($msg);
    }
}
