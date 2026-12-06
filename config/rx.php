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

        // Diagnosis templates: worked out from the doctor's own finalised prescriptions
        'template_min_cases'      => '5',   // prescriptions with the same main diagnosis needed
        'template_medicine_usage' => '40',  // % of those a medicine must appear in
        'template_item_usage'     => '30',  // % a test or advice must appear in
        'template_window_months'  => '12',  // only prescriptions from this many months back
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
