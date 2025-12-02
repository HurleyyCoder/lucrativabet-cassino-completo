<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PixService
{
    /**
     * Create a PIX payment (mock).
     * Returns an array with pix_code and expires_at and a mock txid.
     */
    public function createPayment(User $user, float $amount): array
    {
        // In a real integration, call the PSP (e.g., Banco, Gerencianet, PicPay)
        $pixCode = '000201' . Str::upper(Str::random(20));
        $txid = Str::uuid()->toString();

        // Log for debugging in local/dev
        Log::info('PixService::createPayment', ['user_id' => $user->id, 'amount' => $amount, 'pix_code' => $pixCode, 'txid' => $txid]);

        return [
            'pix_code' => $pixCode,
            'txid' => $txid,
            'expires_at' => now()->addMinutes(30)->toDateTimeString(),
        ];
    }

    /**
     * Handle webhook payload (mock). Return true if handled.
     */
    public function handleWebhook(array $payload): bool
    {
        Log::info('PixService::handleWebhook', $payload);

        // Expecting at least txid or pix_code and status
        $txid = $payload['txid'] ?? null;
        $pixCode = $payload['pix_code'] ?? $payload['pix_code_origem'] ?? null;
        $status = $payload['status'] ?? ($payload['payment_status'] ?? null);

        if (empty($txid) && empty($pixCode)) {
            Log::warning('PixService::handleWebhook missing identifiers', $payload);
            return false;
        }

        // Find payment
        $paymentQuery = \App\Models\PixPayment::query();
        if ($txid) {
            $paymentQuery->where('txid', $txid);
        }
        if ($pixCode) {
            $paymentQuery->orWhere('pix_code', $pixCode);
        }

        $payment = $paymentQuery->first();
        if (! $payment) {
            Log::warning('PixService::handleWebhook payment not found', ['txid' => $txid, 'pix_code' => $pixCode]);
            return false;
        }

        // Normalize status: treat any "paid"/"confirmed" equivalents as paid
        $paidStatuses = ['paid', 'confirmed', 'success', 'succeeded'];
        $isPaid = $status && in_array(strtolower($status), $paidStatuses, true);

        if ($isPaid && $payment->status !== 'paid') {
            // credit the user's wallet
            \DB::transaction(function () use ($payment, $txid, $payload) {
                $payment->status = 'paid';
                if ($txid) {
                    $payment->txid = $txid;
                }
                $payment->metadata = array_merge(is_array($payment->metadata) ? $payment->metadata : [], $payload);
                $payment->save();

                // Wallet and transaction
                $wallet = \App\Models\Wallet::firstOrCreate(['user_id' => $payment->user_id], ['balance' => 0]);
                $newBalance = bcadd($wallet->balance, $payment->amount, 2);
                $wallet->balance = $newBalance;
                $wallet->save();

                \App\Models\Transaction::create([
                    'user_id' => $payment->user_id,
                    'wallet_id' => $wallet->id,
                    'type' => 'deposit',
                    'amount' => $payment->amount,
                    'balance_after' => $newBalance,
                    'metadata' => json_encode(['pix_payment_id' => $payment->id, 'payload' => $payload]),
                ]);
            });

            Log::info('PixService::handleWebhook credited wallet', ['payment_id' => $payment->id]);
            return true;
        }

        // If not a paid event, just update status
        if ($status) {
            $payment->status = $status;
            $payment->metadata = array_merge(is_array($payment->metadata) ? $payment->metadata : [], $payload);
            $payment->save();
            return true;
        }

        return false;
    }
}
