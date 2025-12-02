<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PixPayment extends Model
{
    use HasFactory;

    protected $table = 'pix_payments';

    protected $fillable = [
        'user_id', 'amount', 'status', 'pix_code', 'txid', 'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'decimal:2',
    ];
}
