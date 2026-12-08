<?php
$u = user();
$age = $u ? age_on($u['dob']) : (int) (post('age') ?: 30);
$deps = $u && !is_post() ? (int) q('SELECT count(*) FROM dependants WHERE user_id=?', [$u['id']])->fetchColumn() : (int) post('dependants');
$opts = ['car' => 'I own a car', 'bike' => 'I ride a motorcycle', 'home' => 'I own or rent a home with valuables',
         'business' => 'I run a business', 'farm' => 'I farm', 'loan' => 'I have a loan'];
$has = [];
foreach ($opts as $k => $_) $has[$k] = post($k) === '1';

$form = '<form method="post" class="box">' . csrf_field();
if (!$u) $form .= '<label>Age<input type="number" name="age" min="18" max="100" value="' . e($age) . '"></label>';
$form .= '<label>People who depend on you<input type="number" name="dependants" min="0" max="20" value="' . e($deps) . '"></label>';
foreach ($opts as $k => $label) $form .= '<label class="check"><input type="checkbox" name="' . $k . '" value="1"' . ($has[$k] ? ' checked' : '') . '> ' . $label . '</label>';
$form .= '<button>Show my cover plan</button></form>';

$out = '';
if (is_post()) {
    $rows = [];
    foreach (recommend($age, $deps, $has) as $code => $why) {
        $p = q('SELECT * FROM products WHERE code=? AND active', [$code])->fetch();
        if (!$p || $age < $p['min_age'] || $age > $p['max_age']) continue;
        $rows[] = ['<a href="/quote?code=' . e($code) . '">' . e($p['name']) . '</a>', e($why)];
    }
    $out = '<h2>Suggested for you</h2>' . table(['Cover', 'Why'], $rows);
}
render('What do I need?', $form . $out);
