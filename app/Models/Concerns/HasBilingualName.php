<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** For lists with an English and a Bangla name (vitals, diagnoses). */
trait HasBilingualName
{
    public function name(?string $lang = null): string
    {
        $lang ??= app()->getLocale();

        return $lang === 'bn' && $this->name_bn ? $this->name_bn : $this->name_en;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}
