<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class RegistrationRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registration_requests';

    protected $fillable = [
        'name',
        'username',
        'password',
        'email',
        'phone',
        'address',
        'cnic_front_path',
        'cnic_back_path',
        'preferred_cme_ids',
        'preferred_city_ids',
        'preferred_sector_ids',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'created_via',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'preferred_cme_ids' => 'array',
            'preferred_city_ids' => 'array',
            'preferred_sector_ids' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The admin user who reviewed this request.
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Scope to pending requests, newest first.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function getCnicFrontUrlAttribute(): ?string
    {
        return $this->resolveCnicUrl($this->cnic_front_path);
    }

    public function getCnicBackUrlAttribute(): ?string
    {
        return $this->resolveCnicUrl($this->cnic_back_path);
    }

    /**
     * Build a public URL for a stored CNIC image.
     *
     * New CNICs are written to the "public" disk (see RegistrationApiController),
     * so that disk is checked first. Only rows created before that change live on
     * the S3/RustFS disk. Previously this always returned the s3 URL without
     * probing, so the admin screens showed 404 images for public-disk files.
     */
    protected function resolveCnicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach (['public', 's3'] as $disk) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    return Storage::disk($disk)->url($path);
                }
            } catch (\Throwable $e) {
                // Probe the next disk.
            }
        }

        // Last resort: serve it from the app origin (same host as the public disk).
        return url('storage/' . ltrim($path, '/'));
    }
}
