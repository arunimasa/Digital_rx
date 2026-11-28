<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Gap-safe counters for patient IDs and Rx numbers.
 * The row is locked while incrementing, so two users saving at the same
 * moment can never get the same number.
 */
class Sequence extends Model
{
    protected $fillable = ['name', 'year', 'last_number'];

    public static function next(string $name, int $year = 0): int
    {
        return DB::transaction(function () use ($name, $year) {
            $now = now();
            DB::table('sequences')->insertOrIgnore([
                'name' => $name, 'year' => $year, 'last_number' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $row = DB::table('sequences')->where(['name' => $name, 'year' => $year])->lockForUpdate()->first();
            $next = $row->last_number + 1;

            DB::table('sequences')->where('id', $row->id)->update(['last_number' => $next, 'updated_at' => $now]);

            return $next;
        });
    }
}
