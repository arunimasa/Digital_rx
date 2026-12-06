<?php

use App\Support\DefaultLists;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves what existing prescriptions hold in columns into the new detail
 * tables, then removes the old columns:
 *   vitals columns   → prescription_vitals
 *   next_visit_date  → prescription_follow_ups
 *   advice text      → advices + prescription_advices (one row per line)
 *   diagnosis text   → diagnoses + prescription_diagnoses (one per line; long lines stay as notes)
 *   prescription_tests → tests + prescription_investigations
 * The advice / test lists kept in Settings become rows of the new lists.
 */
return new class extends Migration
{
    private const VITAL_COLUMNS = ['pulse', 'temperature', 'weight', 'height', 'spo2', 'resp_rate'];

    public function up(): void
    {
        Schema::useNativeSchemaOperationsIfPossible();
        DefaultLists::load();
        $now = now();

        // Lists the admin kept in Settings
        $setting = fn ($key) => DB::table('settings')->where('key', $key)->value('value');
        foreach (['bn' => 'advice_presets_bn', 'en' => 'advice_presets_en'] as $lang => $key) {
            foreach ($this->lines($setting($key)) as $i => $text) {
                $this->adviceId($text, $lang, 100 + $i);
            }
        }
        foreach ($this->lines($setting('test_presets')) as $i => $name) {
            $this->testId($name, 100 + $i);
        }
        DB::table('settings')->whereIn('key', ['advice_presets_bn', 'advice_presets_en', 'test_presets'])->delete();

        $vitals = DB::table('vitals')->pluck('id', 'code');

        DB::table('prescriptions')->orderBy('id')->chunkById(200, function ($rows) use ($vitals, $now) {
            foreach ($rows as $rx) {
                // Vitals
                $values = [];
                if ($rx->bp_systolic || $rx->bp_diastolic) {
                    $values['bp'] = $rx->bp_systolic . '/' . $rx->bp_diastolic;
                }
                foreach (self::VITAL_COLUMNS as $col) {
                    if ($rx->{$col} !== null && $rx->{$col} !== '') {
                        $v = (string) $rx->{$col};
                        $values[$col] = str_contains($v, '.') ? rtrim(rtrim($v, '0'), '.') : $v; // 65.00 → 65
                    }
                }
                foreach ($values as $code => $value) {
                    DB::table('prescription_vitals')->insert([
                        'prescription_id' => $rx->id, 'vital_id' => $vitals[$code], 'value' => $value,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                // Follow-up
                if ($rx->next_visit_date) {
                    DB::table('prescription_follow_ups')->insert([
                        'prescription_id' => $rx->id, 'visit_date' => $rx->next_visit_date, 'sort_order' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                // Advice, one line each
                foreach (array_values(array_unique($this->lines($rx->advice))) as $i => $text) {
                    $id = $this->adviceId(mb_substr($text, 0, 191), $rx->language ?: 'bn');
                    DB::table('prescription_advices')->insertOrIgnore([
                        'prescription_id' => $rx->id, 'advice_id' => $id, 'sort_order' => $i + 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                // Diagnosis: short lines become list entries, anything else stays as a note
                $lines = $this->lines($rx->diagnosis);
                if ($lines && collect($lines)->every(fn ($l) => mb_strlen($l) <= 150)) {
                    foreach (array_values(array_unique($lines)) as $i => $name) {
                        DB::table('prescription_diagnoses')->insertOrIgnore([
                            'prescription_id' => $rx->id, 'diagnosis_id' => $this->diagnosisId($name), 'sort_order' => $i + 1,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                    DB::table('prescriptions')->where('id', $rx->id)->update(['diagnosis' => null]);
                }
            }
        });

        // Tests
        DB::table('prescription_tests')->orderBy('id')->chunkById(500, function ($rows) use ($now) {
            foreach ($rows as $t) {
                DB::table('prescription_investigations')->insertOrIgnore([
                    'prescription_id' => $t->prescription_id, 'test_id' => $this->testId(mb_substr(trim($t->test_name), 0, 150)),
                    'sort_order' => $t->sort_order, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });

        Schema::dropIfExists('prescription_tests');

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropIndex(['next_visit_date']);
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['bp_systolic', 'bp_diastolic', ...self::VITAL_COLUMNS, 'advice', 'next_visit_date']);
        });
    }

    public function down(): void
    {
        Schema::useNativeSchemaOperationsIfPossible();

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('height', 5, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->unsignedTinyInteger('resp_rate')->nullable();
            $table->text('advice')->nullable();
            $table->date('next_visit_date')->nullable()->index();
        });

        Schema::create('prescription_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->string('test_name', 191);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Copy back what fits in the old columns
        $codes = DB::table('vitals')->pluck('code', 'id');
        foreach (DB::table('prescription_vitals')->get() as $v) {
            $code = $codes[$v->vital_id] ?? null;
            if ($code === 'bp') {
                [$s, $d] = array_pad(explode('/', $v->value), 2, null);
                DB::table('prescriptions')->where('id', $v->prescription_id)->update(['bp_systolic' => $s ?: null, 'bp_diastolic' => $d ?: null]);
            } elseif (in_array($code, self::VITAL_COLUMNS, true) && is_numeric($v->value)) {
                DB::table('prescriptions')->where('id', $v->prescription_id)->update([$code => $v->value]);
            }
        }
        foreach (DB::table('prescription_follow_ups')->orderBy('sort_order')->get()->unique('prescription_id') as $f) {
            DB::table('prescriptions')->where('id', $f->prescription_id)->update(['next_visit_date' => $f->visit_date]);
        }
        foreach (DB::table('prescription_advices')->join('advices', 'advices.id', '=', 'advice_id')->orderBy('prescription_advices.sort_order')->get(['prescription_id', 'text'])->groupBy('prescription_id') as $id => $lines) {
            DB::table('prescriptions')->where('id', $id)->update(['advice' => $lines->pluck('text')->implode("\n")]);
        }
        foreach (DB::table('prescription_investigations')->join('tests', 'tests.id', '=', 'test_id')->get(['prescription_id', 'name', 'prescription_investigations.sort_order']) as $t) {
            DB::table('prescription_tests')->insert(['prescription_id' => $t->prescription_id, 'test_name' => $t->name, 'sort_order' => $t->sort_order, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (DB::table('prescription_diagnoses')->join('diagnoses', 'diagnoses.id', '=', 'diagnosis_id')->orderBy('prescription_diagnoses.sort_order')->get(['prescription_id', 'name_en'])->groupBy('prescription_id') as $id => $rows) {
            $note = DB::table('prescriptions')->where('id', $id)->value('diagnosis');
            DB::table('prescriptions')->where('id', $id)->update(['diagnosis' => trim($rows->pluck('name_en')->implode("\n") . "\n" . $note)]);
        }

        DB::table('prescription_follow_ups')->delete();
        DB::table('prescription_advices')->delete();
        DB::table('prescription_investigations')->delete();
        DB::table('prescription_diagnoses')->delete();
        DB::table('prescription_vitals')->delete();
    }

    private function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
    }

    private function adviceId(string $text, string $lang, int $sort = 500): int
    {
        $id = DB::table('advices')->where('language', $lang)->where('text', $text)->value('id');

        return $id ?? DB::table('advices')->insertGetId(['text' => $text, 'language' => $lang, 'sort_order' => $sort, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function testId(string $name, int $sort = 500): int
    {
        $id = DB::table('tests')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id');

        return $id ?? DB::table('tests')->insertGetId(['name' => $name, 'sort_order' => $sort, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function diagnosisId(string $name): int
    {
        $lower = mb_strtolower($name);
        $id = DB::table('diagnoses')->whereRaw('LOWER(name_en) = ?', [$lower])->orWhere('name_bn', $name)->value('id');

        return $id ?? DB::table('diagnoses')->insertGetId(['name_en' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }
};
