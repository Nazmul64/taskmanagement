<?php

namespace App\Modules\Wallet\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';

    protected $appends = ['image_url'];

    protected $fillable = [
        'name',
        'image',
        'code',
        'method_type',
        'currency',
        'account_number',
        'payment_link',
        'account_type',
        'instructions',
        'supports_deposit',
        'supports_withdrawal',
        'withdrawal_commission_percent',
        'min_withdrawal_amount',
        'max_withdrawal_amount',
        'is_active',
        'display_order',
    ];

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }
        if (str_starts_with($this->image, 'uploads/')) {
            return asset($this->image);
        }

        return asset('storage/'.$this->image);
    }

    protected function casts(): array
    {
        return [
            'supports_deposit' => 'boolean',
            'supports_withdrawal' => 'boolean',
            'withdrawal_commission_percent' => 'decimal:2',
            'min_withdrawal_amount' => 'decimal:2',
            'max_withdrawal_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
