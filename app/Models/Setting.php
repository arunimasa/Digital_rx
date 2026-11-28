<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use Auditable;

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'rx.settings';

    public static function cached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::cached()[$key] ?? null;

        return $value === null || $value === '' ? ($default ?? config("rx.defaults.$key")) : $value;
    }

    /** One value per line, for list-type settings such as advice presets. */
    public static function lines(string $key): array
    {
        $value = static::get($key);

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value))));
    }

    public static function put(string $key, mixed $value): void
    {
        $setting = static::firstOrNew(['key' => $key]);
        $setting->value = $value;
        $setting->save();
        Cache::forget(self::CACHE_KEY);
    }
}
