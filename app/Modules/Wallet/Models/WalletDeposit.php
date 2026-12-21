<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletDeposit extends Model
{
    protected $table = 'wallet_deposits';

    protected $appends = ['proof_url'];

    protected $fillable = [
        'deposit_code',
        'user_id',
        'payment_method_id',
        'payment_method_name',
        'amount',
        'currency',
        'input_amount',
        'exchange_rate',
        'sender_number',
        'transaction_id',
        'payment_proof',
        'status',
        'admin_notes',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'input_amount' => 'decimal:4',
            'exchange_rate' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getProofUrlAttribute(): ?string
    {
        if (! $this->payment_proof) {
            return null;
        }

        if (str_starts_with($this->payment_proof, 'uploads/')) {
            return asset($this->payment_proof);
        }

        return asset('storage/'.$this->payment_proof);
    }
}
