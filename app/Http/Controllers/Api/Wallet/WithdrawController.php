<?php

namespace App\Http\Controllers\Api\Wallet;

use App\Http\Controllers\Controller;
use App\Models\PixWithdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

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

        // NOTE: This implementation does NOT deduct balance. Integrate with Wallet/Transaction system.
        $withdrawal = PixWithdrawal::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'status' => 'pending',
            'pix_key' => $pixKey,
            'metadata' => json_encode(['requested_at' => now()->toDateTimeString()]),
        ]);

        Log::info('Pix withdrawal requested', ['user' => $user->id, 'withdrawal_id' => $withdrawal->id, 'amount' => $amount]);

        return response()->json(['withdrawal_id' => $withdrawal->id, 'status' => $withdrawal->status]);
    }
}
