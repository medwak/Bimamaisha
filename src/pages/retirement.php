<?php
$u = user();
$v = [];
foreach (['age' => $u ? age_on($u['dob']) : 30, 'retire' => 60, 'monthly' => 5000, 'saved' => 0, 'growth' => 9, 'inflation' => 5, 'gross' => 80000] as $k => $default) {
    $v[$k] = (float) (post($k) !== '' ? post($k) : $default);
}
$v['age'] = min(max($v['age'], 18), 100);
$v['retire'] = min(max($v['retire'], $v['age']), 100);
$v['growth'] = min(max($v['growth'], 0), 30);
$v['inflation'] = min(max($v['inflation'], 0), 30);

$labels = ['age' => 'Age now', 'retire' => 'Retire at', 'monthly' => 'Monthly saving (KES)', 'saved' => 'Already saved (KES)',
           'growth' => 'Yearly growth %', 'inflation' => 'Yearly inflation %', 'gross' => 'Monthly gross salary (KES)'];
$form = '<form method="post" class="box">' . csrf_field();
foreach ($labels as $k => $label) $form .= "<label>$label<input type=\"number\" step=\"any\" name=\"$k\" value=\"" . e($v[$k]) . '"></label>';
$form .= '<button>Calculate</button></form>';

$r = retirement((int) $v['age'], (int) $v['retire'], max(0, $v['monthly']), max(0, $v['saved']), $v['growth'], $v['inflation']);
$s = statutory($v['gross']);
$out = '<div class="grid"><div class="card"><small>Fund at retirement</small><h3>' . money($r['fund']) . '</h3></div>'
     . '<div class="card"><small>In today\'s money</small><h3>' . money($r['real']) . '</h3></div>'
     . '<div class="card"><small>Monthly income for 20 years, today\'s money</small><h3>' . money($r['income']) . '</h3></div></div>'
     . '<p class="muted">An estimate, not a promise. Returns vary, and tax and fees are not included.</p>'
     . '<h2>Your statutory cover from salary</h2>'
     . table(['Scheme', 'Your monthly share'], [['SHIF (health)', money($s['shif'])], ['NSSF (retirement, employer matches)', money($s['nssf'])]]);
render('Retirement planner', $out . '<h2>Change the figures</h2>' . $form);
