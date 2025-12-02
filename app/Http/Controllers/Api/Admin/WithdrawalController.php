<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PixWithdrawal;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawalController extends Controller
{
    // List pending withdrawals (simple)
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $withdrawals = PixWithdrawal::orderBy('created_at', 'desc')->paginate(50);
        return response()->json($withdrawals);
    }

    // Approve a withdrawal: mark completed and attach txid
    public function approve(Request $request, $id)
    {
        $this->authorizeAdmin();
        $withdrawal = PixWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return response()->json(['message' => 'Only pending withdrawals can be approved'], 400);
        }

        $txid = $request->input('txid') ?? (string) now()->timestamp . '-' . $withdrawal->id;

        DB::transaction(function () use ($withdrawal, $txid) {
            $withdrawal->status = 'completed';
            $withdrawal->txid = $txid;
            $withdrawal->metadata = array_merge(is_array($withdrawal->metadata) ? $withdrawal->metadata : [], ['approved_at' => now()->toDateTimeString()]);
            $withdrawal->save();

            // Note: balance was already deducted when user requested withdrawal.
            Log::info('Withdrawal approved', ['withdrawal_id' => $withdrawal->id, 'txid' => $txid]);
        });

        return response()->json(['withdrawal_id' => $withdrawal->id, 'status' => $withdrawal->status]);
    }

    // Reject a withdrawal: refund the user
    public function reject(Request $request, $id)
    {
        $this->authorizeAdmin();
        $withdrawal = PixWithdrawal::findOrFail($id);

        if (! in_array($withdrawal->status, ['pending', 'processing'])) {
            return response()->json(['message' => 'Only pending/processing withdrawals can be rejected'], 400);
        }

        DB::transaction(function () use ($withdrawal) {
            $withdrawal->status = 'rejected';
            $withdrawal->metadata = array_merge(is_array($withdrawal->metadata) ? $withdrawal->metadata : [], ['rejected_at' => now()->toDateTimeString()]);
            $withdrawal->save();

            // Refund: credit wallet and create transaction
            $wallet = Wallet::firstOrCreate(['user_id' => $withdrawal->user_id], ['balance' => 0]);
            $newBalance = bcadd($wallet->balance, $withdrawal->amount, 2);
            $wallet->balance = $newBalance;
            $wallet->save();

            Transaction::create([
                'user_id' => $withdrawal->user_id,
                'wallet_id' => $wallet->id,
                'type' => 'refund',
                'amount' => $withdrawal->amount,
                'balance_after' => $newBalance,
                'metadata' => json_encode(['pix_withdrawal_id' => $withdrawal->id]),
            ]);

            Log::info('Withdrawal rejected and refunded', ['withdrawal_id' => $withdrawal->id]);
        });

        return response()->json(['withdrawal_id' => $withdrawal->id, 'status' => $withdrawal->status]);
    }

    protected function authorizeAdmin()
    {
        // Simple authorization: require authenticated user. Replace with proper admin gate/role.
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }
        // If the app has roles, check here. For now assume any auth user can act as admin in this MVP.
        return true;
    }
}
