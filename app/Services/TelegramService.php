<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private string $botToken;
    private array $chatIds;

    public function __construct()
    {
        $this->botToken = (string) config('services.telegram.bot_token');
        $this->chatIds  = (array) config('services.telegram.chat_ids');
    }

    /**
     * ارسال پیام به همه Chat IDهای تنظیم‌شده
     */
    public function sendMessage(string $message): void
    {
        if (empty($this->botToken) || empty($this->chatIds)) {
            $this->logWarning('Telegram bot token or chat ids is not set.');
            return;
        }

        foreach ($this->chatIds as $chatId) {
            $this->sendToChat($chatId, $message);
        }
    }

    /**
     * ارسال به یک chat با retry و لاگ کامل خطا
     * در صورت موفقیت هیچ لاگی ثبت نمی‌شود.
     */
    private function sendToChat(string|int $chatId, string $message): void
    {
        $attempts    = 0;
        $maxAttempts = 3;

        while ($attempts < $maxAttempts) {
            $attempts++;

            try {
                $response = Http::timeout(10)->post(
                    "https://api.telegram.org/bot{$this->botToken}/sendMessage",
                    [
                        'chat_id'                  => $chatId,
                        'text'                     => $message,
                        'parse_mode'               => 'HTML',
                        'disable_web_page_preview' => true,
                    ]
                );

                // موفق → هیچ لاگی ننویس
                if ($response->successful()) {
                    return;
                }

                $status = $response->status();
                $body   = $response->body();

                // rate limit → صبر کن و دوباره تلاش کن
                if ($status === 429) {
                    $retryAfter = (int) ($response->json('parameters.retry_after') ?? 2);
                    $this->logWarning('Telegram rate limit hit, retrying...', [
                        'chat_id'     => $chatId,
                        'retry_after' => $retryAfter,
                        'attempt'     => $attempts,
                    ]);
                    sleep($retryAfter);
                    continue;
                }

                // خطای HTML یا chat_id نامعتبر → retry فایده نداره
                if (in_array($status, [400, 403, 404], true)) {
                    $this->logError('Telegram API rejected the message', [
                        'chat_id' => $chatId,
                        'status'  => $status,
                        'body'    => $body,
                        'message' => $message,
                    ]);
                    return;
                }

                // سایر خطاها → retry
                $this->logWarning('Telegram API error, retrying...', [
                    'chat_id' => $chatId,
                    'status'  => $status,
                    'body'    => $body,
                    'attempt' => $attempts,
                ]);

            } catch (\Throwable $e) {
                $this->logError('Telegram notification failed', [
                    'chat_id' => $chatId,
                    'error'   => $e->getMessage(),
                    'attempt' => $attempts,
                ]);
            }

            if ($attempts < $maxAttempts) {
                sleep(1);
            }
        }

        $this->logError('Telegram notification gave up after retries', [
            'chat_id' => $chatId,
        ]);
    }

    /**
     * پیام پرداخت موفق (عمومی برای همه درگاه‌ها)
     */
    public function sendPaymentSuccess(Transaction $transaction, string $gatewayLabel): void
    {
        $order = $transaction->order;

        if (!$order) {
            $this->logWarning('Telegram: order not found for transaction', [
                'transaction_id' => $transaction->id,
            ]);
            return;
        }

        $recipientName   = e($order->recipient_name ?? '-');
        $recipientMobile = e($order->recipient_mobile ?? '-');
        $province        = e($order->province ?? '-');
        $city            = e($order->city ?? '-');
        $postalAddress   = e($order->postal_address ?? '-');
        $description     = e($order->description ?? '');

        $message  = "🟢 سفارش موفق | {$gatewayLabel}\n\n";
        $message .= "💰 مبلغ: " . number_format($transaction->amount) . " تومان\n\n";
        $message .= "👤 گیرنده: {$recipientName}\n";
        $message .= "📱 موبایل: {$recipientMobile}\n";
        $message .= "📍 آدرس: {$province} - {$city} - {$postalAddress}\n\n";
        $message .= "🚚 روش ارسال: " . e($order->shipping_method->label()) . "\n\n";
        $message .= "🛍 محصولات:\n";

        foreach ($order->items as $item) {
            $title = e($item->product->title ?? 'محصول');
            $message .= "• {$title}\n";
            $message .= "  تعداد: {$item->quantity} عدد\n";
            $message .= "  قیمت واحد: " . number_format($item->price_snapshot) . " تومان\n";

            if ($item->variant_id && $item->variant) {
                $message .= "  تنوع: " . e($item->variant->name) . "\n";
            }
            $message .= "\n";
        }

        if (!empty($description)) {
            $message .= "📝 توضیحات مشتری:\n{$description}\n";
        }

        $message .= "\n⏰ زمان تراکنش: ";
        $message .= english_to_persian_num(verta($transaction->created_at)->format('Y/m/d H:i:s'));

        $this->sendMessage($message);
    }

    /**
     * @deprecated استفاده کن از sendPaymentSuccess
     */
    public function sendTorobPaySuccess(Transaction $transaction, string $torobpayTransactionId): void
    {
        $this->sendPaymentSuccess($transaction, 'ترب پی');
    }

    // ---------------------------------------------------------------
    // helper های لاگ اختصاصی تلگرام
    // ---------------------------------------------------------------

    private function logError(string $message, array $context = []): void
    {
        Log::channel('telegram')->error($message, $context);
    }

    private function logWarning(string $message, array $context = []): void
    {
        Log::channel('telegram')->warning($message, $context);
    }

    private function logInfo(string $message, array $context = []): void
    {
        Log::channel('telegram')->info($message, $context);
    }
}