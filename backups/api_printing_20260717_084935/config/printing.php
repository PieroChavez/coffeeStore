<?php

return [
    'issuer' => [
        'legal_name' => env(
            'PRINT_ISSUER_LEGAL_NAME',
            'FLOR Y CANELA LOUNGE BAR',
        ),
        'ruc' => env('PRINT_ISSUER_RUC', '20616217942'),
        'address' => env(
            'PRINT_ISSUER_ADDRESS',
            'AV. GIRALDEZ NRO. 675 (COSTADO DE MIGRACIONES)',
        ),
        'district' => env('PRINT_ISSUER_DISTRICT', 'HUANCAYO'),
        'province' => env('PRINT_ISSUER_PROVINCE', 'HUANCAYO'),
        'department' => env('PRINT_ISSUER_DEPARTMENT', 'JUNIN'),
        'phone' => env('PRINT_ISSUER_PHONE', '987359511'),
        'email' => env('PRINT_ISSUER_EMAIL', 'florycanelahyo@gmail.com'),
    ],

    'claim_seconds' => (int) env('PRINT_JOB_CLAIM_SECONDS', 120),
    'retry_seconds' => (int) env('PRINT_JOB_RETRY_SECONDS', 10),
];
