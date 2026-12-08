<?php
return [
    'db_dsn'  => getenv('DB_DSN')  ?: 'pgsql:host=localhost;port=5432;dbname=bimamaisha',
    'db_user' => getenv('DB_USER') ?: 'postgres',
    'db_pass' => getenv('DB_PASS') ?: 'postgres',

    'grace_days'      => 30,
    'monthly_loading' => 1.05,

    // Statutory figures: confirm against current law before relying on them.
    'training_levy' => 0.002,
    'pcf_levy'      => 0.0025,
    'stamp_duty'    => 40,
    'shif_rate'     => 0.0275,
    'shif_min'      => 300,
    'nssf_rate'     => 0.06,
    'nssf_lel'      => 9000,
    'nssf_uel'      => 108000,
];
