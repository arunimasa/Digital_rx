<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionTest extends Model
{
    protected $fillable = ['prescription_id', 'test_name', 'sort_order'];
}
