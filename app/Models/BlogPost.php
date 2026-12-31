<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPost extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'title', 'slug', 'meta_title', 'excerpt', 'content', 'ai_prompt', 'image', 'published_at', 'view_count', 'meta_description', 'featured'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'featured' => 'boolean',
        ];
    }

    /** Yayında olan yazılar: ileri tarihli yazılar zamanı gelince kendiliğinden görünür. */
    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at->isFuture();
    }

    /** Liste özeti: otomatik üretilmiş kalıp özetler yerine yazının ilk cümlelerini, şablon metinlerde hiçbir şey göstermez. */
    public function getTeaserAttribute(): string
    {
        $excerpt = trim((string) $this->excerpt);
        if ($excerpt !== '' && ! str_contains($excerpt, 'NakliyePark blogda:')) {
            return $excerpt;
        }
        $text = strip_tags(preg_replace(['#<h[1-6][^>]*>.*?</h[1-6]>#is', '#</(p|li)>#i'], ['', ' '], (string) $this->content));
        if (str_contains($text, 'detaylı ele alıyoruz')) {
            return ''; // şablon metin: özet göstermek yazıları birbirinin aynısı gibi gösterir
        }

        return \Illuminate\Support\Str::limit(trim(html_entity_decode(preg_replace('/\s+/u', ' ', $text))), 170);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }
}
