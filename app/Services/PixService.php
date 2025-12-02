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
        // Example: payload contains txid and status
        if (empty($payload['txid'])) {
            return false;
        }

        // Business logic to update PixPayment would go here
        return true;
    }
}
