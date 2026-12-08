<?php
$groups = [];
foreach (q('SELECT * FROM products WHERE active ORDER BY id') as $p) $groups[$p['category']][] = $p;
$body = '<p class="lead">Cover for every stage of life, from birth to old age.</p><p class="jump">';
$i = 0;
foreach (array_keys($groups) as $cat) $body .= '<a href="#c' . $i++ . '">' . e($cat) . '</a>';
$body .= '</p>';
$i = 0;
foreach ($groups as $cat => $list) {
    $body .= '<h2 id="c' . $i++ . '">' . e($cat) . '</h2><div class="grid">';
    foreach ($list as $p) {
        $from = match ($p['kind']) {
            'savings' => 'Save from ' . money($p['base']) . ' a month',
            'flat'    => 'From ' . money($p['base']) . ' a year',
            default   => 'From ' . money(max($p['min_premium'], $p['min_sum'] * $p['base'] / 100)) . ' a year',
        };
        $body .= '<a class="card" href="/quote?code=' . e($p['code']) . '"><h3>' . e($p['name']) . '</h3><p>' . e($p['description'])
               . '</p><small>' . e($from) . ' · ages ' . e($p['min_age']) . '–' . e($p['max_age']) . '</small></a>';
    }
    $body .= '</div>';
}
render('Insurance, all round', $body);
