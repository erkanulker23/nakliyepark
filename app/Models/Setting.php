<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    /** Veritabanında şifreli saklanan anahtarlar (yedek sızsa bile okunamaz). */
    public const SECRET_KEYS = ['iyzico_secret_key', 'iyzico_api_key', 'openai_api_key', 'mail_password', 'defter_api_cookie'];

    private const ENC_PREFIX = 'enc:';

    /** Tüm ayarlar istek başına bir kez okunur. */
    private static function map(): array
    {
        $app = app();
        if (! $app->bound('settings.map')) {
            $app->scoped('settings.map', fn () => new \ArrayObject(self::query()->pluck('value', 'key')->all()));
        }

        return $app->make('settings.map')->getArrayCopy();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $map = self::map();

        return array_key_exists($key, $map) ? self::reveal($key, $map[$key]) : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general'): void
    {
        $value = is_array($value) || is_object($value) ? json_encode($value) : (string) $value;
        if ($value !== '' && in_array($key, self::SECRET_KEYS, true)) {
            $value = self::ENC_PREFIX.Crypt::encryptString($value);
        }
        self::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        app()->forgetInstance('settings.map');
    }

    public static function getMany(array $keys): array
    {
        return array_combine($keys, array_map(fn ($k) => self::get($k), $keys));
    }

    private static function reveal(string $key, mixed $value): mixed
    {
        if (! is_string($value) || ! in_array($key, self::SECRET_KEYS, true) || ! str_starts_with($value, self::ENC_PREFIX)) {
            return $value;
        }
        try {
            return Crypt::decryptString(substr($value, strlen(self::ENC_PREFIX)));
        } catch (DecryptException) {
            Log::error('Ayar çözülemedi, yeniden girilmeli', ['key' => $key]);

            return '';
        }
    }
}
