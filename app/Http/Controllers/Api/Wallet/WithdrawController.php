<?php

namespace App\Http\Controllers\Api\Wallet;

use App\Http\Controllers\Controller;
use App\Models\PixWithdrawal;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class WithdrawController extends Controller
{
    /**
     * Request a PIX withdrawal. This creates a pending withdrawal record.
     * Real transfer should be processed manually by admin or by an integrated PSP.
     */
    public function request(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'pix_key' => 'required|string',
        ]);

        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $amount = (float) $request->input('amount');
        $pixKey = $request->input('pix_key');
        // Using DB transaction to ensure wallet and transaction consistency
        $result = DB::transaction(function () use ($user, $amount, $pixKey) {
            // Get or create wallet
            $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);

            if (bccomp($wallet->balance, $amount, 2) < 0) {
                return ['error' => 'Insufficient balance'];
            }

            // Deduct balance
            $newBalance = bcsub($wallet->balance, $amount, 2);
            $wallet->balance = $newBalance;
            $wallet->save();

            // Create transaction record
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'type' => 'withdrawal',
                'amount' => -1 * $amount,
                'balance_after' => $newBalance,
                'metadata' => json_encode(['pix_key' => $pixKey, 'requested_at' => now()->toDateTimeString()]),
            ]);

            // Create withdrawal record
            $withdrawal = PixWithdrawal::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'status' => 'pending',
                'pix_key' => $pixKey,
                'txid' => null,
                'metadata' => json_encode(['transaction_id' => $transaction->id]),
            ]);

            return ['withdrawal' => $withdrawal, 'transaction' => $transaction];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 400);
        }

        Log::info('Pix withdrawal requested', ['user' => $user->id, 'withdrawal_id' => $result['withdrawal']->id, 'amount' => $amount]);

        return response()->json(['withdrawal_id' => $result['withdrawal']->id, 'status' => $result['withdrawal']->status]);
    }
}
