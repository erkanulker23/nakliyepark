<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistanceCalculation extends Model
{
    protected $fillable = ['from_label', 'to_label', 'km', 'route_label'];

    protected $casts = [
        'km' => 'integer',
    ];

    /** Yarım kalan ve tekrar eden kayıtlar elenmiş son 10 mesafe hesaplaması (herkes için global). */
    public static function lastTen(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reject(fn ($r) => preg_match('/seçin|Yükleniyor|Hata|İlçe yok/u', $r->from_label.' '.$r->to_label.' '.$r->route_label) === 1)
            ->unique(fn ($r) => $r->from_label.'|'.$r->to_label)
            ->take(10)
            ->values();
    }
}
