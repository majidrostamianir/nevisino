<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\TelegramService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendTelegramTransactionNotification implements ShouldQueue
{
    use Queueable;

    public int $tries   = 5;
    public int $backoff = 10;
    public int $timeout = 60;

    public function __construct(
        public int $transactionId
    ) {}

    public function handle(TelegramService $telegram): void
    {
        $transaction = Transaction::with('order.items.product', 'order.items.variant')
            ->find($this->transactionId);

        if (!$transaction) {
            Log::channel('telegram')->warning('TelegramJob: transaction not found', [
                'transaction_id' => $this->transactionId,
            ]);
            return;
        }

        // اگه هنوز success نشده، چند لحظه بعد دوباره تلاش کن
        if ($transaction->status !== 'success') {
            Log::channel('telegram')->info('TelegramJob: transaction not success yet, releasing', [
                'transaction_id' => $this->transactionId,
                'status'         => $transaction->status,
                'attempt'        => $this->attempts(),
            ]);
            $this->release(5);
            return;
        }

        $label = match ($transaction->payment_gateway) {
            'torobpay' => 'ترب پی',
            'zibal'    => 'زیبال',
            default    => 'آنلاین',
        };

        try {
            $telegram->sendPaymentSuccess($transaction, $label);
        } catch (\Throwable $e) {
            Log::channel('telegram')->error('TelegramJob: sendPaymentSuccess threw exception', [
                'transaction_id' => $this->transactionId,
                'error'          => $e->getMessage(),
            ]);
            throw $e; // اجازه بده queue دوباره تلاش کنه
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::channel('telegram')->error('TelegramJob failed permanently', [
            'transaction_id' => $this->transactionId,
            'error'          => $e->getMessage(),
        ]);
    }
}