<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycSubmission extends Model
{
    protected $table = 'kyc_submissions';

    protected $fillable = [
        'user_id',
        'applicant_category',
        'document_type',
        'full_name',
        'document_number',
        'front_image',
        'back_image',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getFrontImageUrlAttribute(): ?string
    {
        return $this->resolveUrl($this->front_image);
    }

    public function getBackImageUrlAttribute(): ?string
    {
        return $this->resolveUrl($this->back_image);
    }

    public function getDocumentTypeLabelAttribute(): string
    {
        return match ($this->document_type) {
            'nid' => 'National ID (NID)',
            'driving_license' => 'Driving License',
            'passport' => 'Passport',
            'birth_certificate' => 'Birth Certificate (Student)',
            default => ucfirst(str_replace('_', ' ', (string) $this->document_type)),
        };
    }

    private function resolveUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }
}
