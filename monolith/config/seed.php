<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Data Seeder
    |--------------------------------------------------------------------------
    |
    | Kredensial akun demo yang dibuat oleh DemoDataSeeder. Nilai ini sejalan
    | dengan pengaturan seed di backend FastAPI.
    |
    */

    'admin_email' => env('SEED_ADMIN_EMAIL', 'admin@sagara.co.id'),
    'admin_password' => env('SEED_ADMIN_PASSWORD', 'Admin#2026'),
    'operator_email' => env('SEED_OPERATOR_EMAIL', 'operator@sagara.co.id'),
    'operator_password' => env('SEED_OPERATOR_PASSWORD', 'Operator#2026'),
    'qc_email' => env('SEED_QC_EMAIL', 'qc@sagara.co.id'),
    'qc_password' => env('SEED_QC_PASSWORD', 'QC#2026'),

];
