<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DosePreset extends Model
{
    public const TYPES = ['dose', 'timing', 'duration', 'instruction'];

    protected $fillable = ['type', 'label_bn', 'label_en', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /** ['dose' => ['১+০+১', ...], 'timing' => [...], ...] in the given language. */
    public static function grouped(string $lang): array
    {
        $out = array_fill_keys(self::TYPES, []);

        static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->each(function (self $p) use (&$out, $lang) {
                $out[$p->type][] = $lang === 'en' ? ($p->label_en ?: $p->label_bn) : $p->label_bn;
            });

        return $out;
    }
}
