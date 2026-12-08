<?php
require_once __DIR__ . '/../src/bootstrap.php';
$r = run_renewals();
echo date('c') . " lapsed={$r['lapsed']} reminded={$r['reminded']}\n";
