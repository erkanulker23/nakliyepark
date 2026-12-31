<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Review extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'company_id', 'ihale_id', 'rating', 'comment', 'video_path'];

    protected static function booted(): void
    {
        static::deleting(function (Review $review) {
            if ($review->video_path && Storage::disk('public')->exists($review->video_path)) {
                Storage::disk('public')->delete($review->video_path);
            }
        });
    }

    /** Herkese açık sayfada yazarın soyadı kısaltılır: "Ayşe Y." */
    public function getPublicAuthorAttribute(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->user?->name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $parts) {
            return 'Misafir';
        }

        return count($parts) === 1 ? $parts[0] : $parts[0].' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.';
    }

    public function getVideoUrlAttribute(): ?string
    {
        return $this->video_path ? (str_starts_with($this->video_path, 'http') ? $this->video_path : asset('storage/'.$this->video_path)) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function ihale(): BelongsTo
    {
        return $this->belongsTo(Ihale::class);
    }
}
