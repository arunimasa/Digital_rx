<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineImport extends Model
{
    protected $fillable = ['user_id', 'file_name', 'total_rows', 'success_rows', 'failed_rows', 'errors', 'status'];

    protected $casts = ['errors' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
