<?php

namespace App\Http\Controllers\Api\Wallet;

use App\Http\Controllers\Controller;
use App\Models\PixPayment;
use App\Services\PixService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PixController extends Controller
{
    protected PixService $pixService;

    public function __construct(PixService $pixService)
    {
        $this->pixService = $pixService;
    }

    /**
     * Create PIX deposit and return pix_code + txid
     */
    public function create(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $amount = (float) $request->input('amount');

        $pixData = $this->pixService->createPayment($user, $amount);

        $payment = PixPayment::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'status' => 'pending',
            'pix_code' => $pixData['pix_code'] ?? null,
            'txid' => $pixData['txid'] ?? null,
            'metadata' => json_encode(['expires_at' => $pixData['expires_at'] ?? null]),
        ]);

        return response()->json([
            'payment_id' => $payment->id,
            'pix_code' => $pixData['pix_code'],
            'txid' => $pixData['txid'],
            'expires_at' => $pixData['expires_at'],
        ]);
    }

    /**
     * Webhook endpoint that PSP calls when PIX payment status changes
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();
        Log::info('PixController::webhook', $payload);

        $handled = $this->pixService->handleWebhook($payload);

        // In a real implementation you would find PixPayment by txid and update status
        return response()->json(['handled' => $handled]);
    }
}
