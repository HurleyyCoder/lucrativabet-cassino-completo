<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PixWithdrawal extends Model
{
    use HasFactory;

    protected $table = 'pix_withdrawals';

    protected $fillable = [
        'user_id', 'amount', 'status', 'pix_key', 'txid', 'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'decimal:2',
    ];
}
