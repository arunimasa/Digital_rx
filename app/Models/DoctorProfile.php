<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\Auditable;
use Illuminate\Support\Facades\Storage;

class DoctorProfile extends Model
{
    use Auditable;

    protected $fillable = [
        'user_id', 'name_en', 'name_bn', 'degrees', 'specialty', 'bmdc_no',
        'chamber_name', 'chamber_address', 'chamber_phone', 'visiting_hours',
        'signature_path', 'logo_path', 'default_paper_size',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getSignatureUrlAttribute(): ?string
    {
        return $this->signature_path ? asset('storage/' . ltrim($this->signature_path, '/')) : null;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/' . ltrim($this->logo_path, '/')) : null;
    }

    /** Absolute file paths, used by the PDF renderer (it cannot fetch URLs). */
    public function signatureFile(): ?string
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $this->signature_path && $disk->exists($this->signature_path)
            ? $disk->path($this->signature_path) : null;
    }

    public function logoFile(): ?string
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $this->logo_path && $disk->exists($this->logo_path)
            ? $disk->path($this->logo_path) : null;
    }

    /** Doctor name in the prescription's language. */
    public function displayName(string $lang = 'en'): string
    {
        return $lang === 'bn' && $this->name_bn ? $this->name_bn : $this->name_en;
    }
}
