<?php

return [

    /*
    | Fallback values for the settings table (Admin > Settings can override them).
    */
    'defaults' => [
        'clinic_name'          => 'My Clinic',
        'patient_code_prefix'  => 'P',
        'rx_number_prefix'     => 'RX',
        'default_paper_size'   => 'A4',
        'default_language'     => 'bn',
        'qr_verify_enabled'    => '1',
        'print_show_logo'      => '1',
        'follow_up_alert_days' => '3',
        'backup_keep_days'     => '14',

        'advice_presets_bn' => implode("\n", [
            'প্রচুর পানি পান করবেন',
            'তেল-চর্বি জাতীয় খাবার এড়িয়ে চলবেন',
            'নিয়মিত হাঁটবেন (দৈনিক ৩০ মিনিট)',
            'ধূমপান বর্জন করবেন',
            'লবণ কম খাবেন',
            'মিষ্টি জাতীয় খাবার পরিহার করবেন',
            'পর্যাপ্ত বিশ্রাম নিবেন',
            'সমস্যা বাড়লে দ্রুত যোগাযোগ করবেন',
            'পরবর্তী সাক্ষাতে রিপোর্ট সঙ্গে আনবেন',
        ]),
        'advice_presets_en' => implode("\n", [
            'Drink plenty of water',
            'Avoid oily and fatty food',
            'Walk regularly (30 minutes daily)',
            'Stop smoking',
            'Reduce salt intake',
            'Avoid sweets and sugary drinks',
            'Take adequate rest',
            'Contact immediately if symptoms worsen',
            'Bring reports at the next visit',
        ]),
        'test_presets' => implode("\n", [
            'CBC', 'ESR', 'RBS', 'FBS & 2HABF', 'HbA1c', 'S. Creatinine', 'SGPT', 'Lipid profile', 'S. Electrolytes',
            'TSH', 'Urine R/E', 'Stool R/E', 'X-ray chest P/A view', 'ECG', 'USG of whole abdomen', 'Echocardiogram',
            'CRP', 'Widal test', 'Dengue NS1', 'S. Uric acid',
        ]),
    ],

    /*
    | RX-13: allergy groups. If a patient is allergic to any name in a group
    | (or to the group name itself), every medicine whose generic contains any
    | member of that group is flagged. Names are matched case-insensitively.
    */
    'allergy_groups' => [
        'penicillin' => ['penicillin', 'amoxicillin', 'ampicillin', 'cloxacillin', 'flucloxacillin', 'piperacillin', 'co-amoxiclav', 'phenoxymethylpenicillin', 'benzylpenicillin'],
        'cephalosporin' => ['cephalosporin', 'cefixime', 'cefuroxime', 'ceftriaxone', 'cefpodoxime', 'cephalexin', 'cefalexin', 'cefaclor', 'cephradine', 'cefradine', 'cefotaxime', 'ceftazidime', 'cefepime', 'cefadroxil'],
        'sulfa' => ['sulfa', 'sulpha', 'sulfonamide', 'sulfamethoxazole', 'cotrimoxazole', 'co-trimoxazole', 'sulfasalazine'],
        'nsaid' => ['nsaid', 'aspirin', 'ibuprofen', 'diclofenac', 'naproxen', 'aceclofenac', 'ketorolac', 'mefenamic acid', 'etoricoxib', 'celecoxib', 'indomethacin', 'piroxicam', 'tenoxicam', 'flurbiprofen', 'etodolac'],
        'quinolone' => ['quinolone', 'fluoroquinolone', 'ciprofloxacin', 'levofloxacin', 'moxifloxacin', 'ofloxacin', 'norfloxacin'],
        'macrolide' => ['macrolide', 'azithromycin', 'clarithromycin', 'erythromycin'],
        'tetracycline' => ['tetracycline', 'doxycycline', 'minocycline'],
    ],
];
