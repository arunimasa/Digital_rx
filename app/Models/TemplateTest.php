<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateTest extends Model
{
    protected $fillable = ['template_id', 'test_name', 'sort_order'];
}
