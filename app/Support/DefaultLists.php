<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Starting content of the lists a prescription picks from. Loaded by the
 * migration that creates the lists (so upgrades get them too) and safe to load
 * again: rows that already exist are left alone.
 */
class DefaultLists
{
    /** code | English | Bangla | unit | kind | min | max */
    public const VITALS = [
        'bp|BP|রক্তচাপ|mmHg|bp||',
        'pulse|Pulse|নাড়ি|/min|number|20|250',
        'temperature|Temp|তাপমাত্রা|°F|number|90|110',
        'weight|Weight|ওজন|kg|number|0.5|300',
        'height|Height|উচ্চতা|cm|number|30|250',
        'spo2|SpO₂|SpO₂|%|number|50|100',
        'resp_rate|Resp. rate|শ্বাসের হার|/min|number|5|80',
        'rbs|RBS|রক্তে শর্করা (RBS)|mmol/L|number|1|40',
    ];

    /** English | Bangla | ICD-10 */
    public const DIAGNOSES = [
        'Viral fever|ভাইরাল জ্বর|B34.9',
        'Dengue fever|ডেঙ্গু জ্বর|A90',
        'Chikungunya|চিকুনগুনিয়া|A92.0',
        'Typhoid fever|টাইফয়েড জ্বর|A01.0',
        'Malaria|ম্যালেরিয়া|B54',
        'Common cold|সর্দি-কাশি|J00',
        'Acute pharyngitis|গলা প্রদাহ|J02.9',
        'Acute tonsillitis|টনসিলাইটিস|J03.9',
        'Acute sinusitis|সাইনোসাইটিস|J01.9',
        'Allergic rhinitis|অ্যালার্জিক রাইনাইটিস|J30.4',
        'Acute bronchitis|ব্রঙ্কাইটিস|J20.9',
        'Pneumonia|নিউমোনিয়া|J18.9',
        'Bronchial asthma|হাঁপানি|J45.9',
        'COPD|সিওপিডি|J44.9',
        'Pulmonary tuberculosis|যক্ষ্মা|A15.0',
        'Acute gastroenteritis|পেটের পীড়া (গ্যাস্ট্রোএন্টেরাইটিস)|A09',
        'Acute dysentery|আমাশয়|A03.9',
        'Peptic ulcer disease|পেপটিক আলসার|K27.9',
        'Gastritis|গ্যাস্ট্রাইটিস|K29.7',
        'GERD|অ্যাসিড রিফ্লাক্স|K21.9',
        'Irritable bowel syndrome|আইবিএস|K58.9',
        'Constipation|কোষ্ঠকাঠিন্য|K59.0',
        'Acute viral hepatitis|জন্ডিস (ভাইরাল হেপাটাইটিস)|B17.9',
        'Fatty liver|ফ্যাটি লিভার|K76.0',
        'Urinary tract infection|প্রস্রাবের সংক্রমণ|N39.0',
        'Type 2 diabetes mellitus|ডায়াবেটিস (টাইপ ২)|E11.9',
        'Hypertension|উচ্চ রক্তচাপ|I10',
        'Ischaemic heart disease|হৃদরোগ (ইস্কেমিক)|I25.9',
        'Dyslipidaemia|রক্তে চর্বির আধিক্য|E78.5',
        'Hypothyroidism|হাইপোথাইরয়েডিজম|E03.9',
        'Hyperthyroidism|হাইপারথাইরয়েডিজম|E05.9',
        'Iron deficiency anaemia|রক্তস্বল্পতা|D50.9',
        'Osteoarthritis|অস্টিওআর্থ্রাইটিস|M19.9',
        'Rheumatoid arthritis|রিউমাটয়েড আর্থ্রাইটিস|M06.9',
        'Low back pain|কোমর ব্যথা|M54.5',
        'Migraine|মাইগ্রেন|G43.9',
        'Tension headache|টেনশন জনিত মাথাব্যথা|G44.2',
        'Vertigo|মাথা ঘোরা রোগ|R42',
        'Anxiety disorder|উদ্বেগজনিত সমস্যা|F41.9',
        'Depression|বিষণ্ণতা|F32.9',
        'Scabies|খোস-পাঁচড়া|B86',
        'Fungal skin infection|ছত্রাকজনিত চর্মরোগ|B35.9',
        'Urticaria|আমবাত|L50.9',
        'Eczema|একজিমা|L30.9',
        'Conjunctivitis|চোখ ওঠা|H10.9',
        'Acute otitis media|কানের সংক্রমণ|H66.9',
        'Dysmenorrhoea|মাসিকের ব্যথা|N94.6',
    ];

    public const TESTS = [
        'CBC', 'ESR', 'RBS', 'FBS & 2HABF', 'HbA1c', 'S. Creatinine', 'SGPT', 'Lipid profile', 'S. Electrolytes',
        'TSH', 'Urine R/E', 'Stool R/E', 'X-ray chest P/A view', 'ECG', 'USG of whole abdomen', 'Echocardiogram',
        'CRP', 'Widal test', 'Dengue NS1', 'S. Uric acid',
    ];

    public const ADVICE = [
        'bn' => [
            'প্রচুর পানি পান করবেন',
            'তেল-চর্বি জাতীয় খাবার এড়িয়ে চলবেন',
            'নিয়মিত হাঁটবেন (দৈনিক ৩০ মিনিট)',
            'ধূমপান বর্জন করবেন',
            'লবণ কম খাবেন',
            'মিষ্টি জাতীয় খাবার পরিহার করবেন',
            'পর্যাপ্ত বিশ্রাম নিবেন',
            'সমস্যা বাড়লে দ্রুত যোগাযোগ করবেন',
            'পরবর্তী সাক্ষাতে রিপোর্ট সঙ্গে আনবেন',
        ],
        'en' => [
            'Drink plenty of water',
            'Avoid oily and fatty food',
            'Walk regularly (30 minutes daily)',
            'Stop smoking',
            'Reduce salt intake',
            'Avoid sweets and sugary drinks',
            'Take adequate rest',
            'Contact immediately if symptoms worsen',
            'Bring reports at the next visit',
        ],
    ];

    public static function load(): void
    {
        $now = now();

        foreach (self::VITALS as $i => $row) {
            [$code, $en, $bn, $unit, $kind, $min, $max] = explode('|', $row);
            DB::table('vitals')->insertOrIgnore([
                'code' => $code, 'name_en' => $en, 'name_bn' => $bn, 'unit' => $unit ?: null, 'kind' => $kind,
                'min_value' => $min === '' ? null : $min, 'max_value' => $max === '' ? null : $max,
                'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (self::DIAGNOSES as $row) {
            [$en, $bn, $icd] = array_pad(explode('|', $row), 3, '');
            DB::table('diagnoses')->insertOrIgnore([
                'name_en' => $en, 'name_bn' => $bn ?: null, 'icd10' => $icd ?: null,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (self::TESTS as $i => $name) {
            DB::table('tests')->insertOrIgnore(['name' => $name, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }

        foreach (self::ADVICE as $lang => $lines) {
            foreach ($lines as $i => $text) {
                DB::table('advices')->insertOrIgnore(['text' => $text, 'language' => $lang, 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
