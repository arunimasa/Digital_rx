<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Advice extends Model
{
    use Auditable;

    protected $table = 'advices';

    protected $fillable = ['text', 'language', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function prescriptions(): BelongsToMany
    {
        return $this->belongsToMany(Prescription::class, 'prescription_advices')->withPivot('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function toOption(): array
    {
        return ['id' => $this->id, 'name_en' => $this->text, 'name_bn' => null, 'language' => $this->language];
    }
}
