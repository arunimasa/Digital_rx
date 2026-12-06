<?php

namespace Database\Seeders;

use App\Support\DefaultLists;
use Illuminate\Database\Seeder;

/** Vitals, diagnoses, tests and advice to start with. Safe to run again. */
class ListSeeder extends Seeder
{
    public function run(): void
    {
        DefaultLists::load();
    }
}
