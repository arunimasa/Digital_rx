<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasBilingualName;
use Illuminate\Database\Eloquent\Model;

class Vital extends Model
{
    use Auditable, HasBilingualName;

    protected $fillable = ['code', 'name_en', 'name_bn', 'unit', 'kind', 'min_value', 'max_value', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'min_value' => 'float', 'max_value' => 'float'];

    public function toOption(): array
    {
        return $this->only(['id', 'code', 'name_en', 'name_bn', 'unit', 'kind', 'min_value', 'max_value']);
    }
}
