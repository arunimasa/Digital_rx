<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrescriptionTemplate extends Model
{
    use Auditable;

    protected $fillable = ['doctor_id', 'name', 'complaints', 'diagnosis', 'advice', 'is_shared'];

    protected $casts = ['is_shared' => 'boolean'];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id')->withTrashed();
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(TemplateMedicine::class, 'template_id')->orderBy('sort_order');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(TemplateTest::class, 'template_id')->orderBy('sort_order');
    }

    /** Templates a doctor may use: their own plus shared ones. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->hasRole('admin') ? $q : $q->where(fn ($w) => $w->where('doctor_id', $user->id)->orWhere('is_shared', true));
    }

    /** Payload used to fill the prescription form. */
    public function toFormData(): array
    {
        $this->loadMissing('medicines.medicine.generic', 'tests');

        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'complaints' => $this->complaints,
            'diagnosis'  => $this->diagnosis,
            'advice'     => $this->advice,
            'medicines'  => $this->medicines->filter(fn ($tm) => $tm->medicine)->map(fn ($tm) => $tm->medicine->toSuggestion() + [
                'dose' => $tm->dose, 'timing' => $tm->timing, 'duration' => $tm->duration, 'instruction' => $tm->instruction,
            ])->values()->all(),
            'tests'      => $this->tests->pluck('test_name')->all(),
        ];
    }
}
