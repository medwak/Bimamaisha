<?php
$u = require_login();
$rows = [];
foreach (q('SELECT p.*, pr.name FROM policies p JOIN products pr ON pr.id=p.product_id WHERE p.user_id=? ORDER BY p.id DESC', [$u['id']]) as $p) {
    $rows[] = ['<a href="/policy?id=' . e($p['id']) . '">#' . e($p['id']) . ' ' . e($p['name']) . '</a>', badge($p['status']),
               money($p['premium']) . ' ' . e($p['frequency']), e($p['paid_until'] ?? '—')];
}
$claims = [];
foreach (q('SELECT c.* FROM claims c JOIN policies p ON p.id=c.policy_id WHERE p.user_id=? ORDER BY c.id DESC', [$u['id']]) as $c) {
    $claims[] = ['#' . e($c['id']), e($c['incident_date']), money($c['amount']), badge($c['status']),
                 $c['approved'] !== null ? money($c['approved']) : '—', e($c['note'])];
}
$notes = '';
foreach (q('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 5', [$u['id']]) as $n) $notes .= '<li>' . e($n['message']) . '</li>';

render('My cover', '<h2>Policies</h2>' . table(['Policy', 'Status', 'Premium', 'Paid up to'], $rows, 'No policies yet. Pick one from Products.')
    . '<h2>Claims</h2>' . table(['Claim', 'Event date', 'Asked', 'Status', 'Approved', 'Note'], $claims)
    . '<h2>Messages</h2>' . ($notes ? "<ul>$notes</ul>" : '<p class="muted">Nothing yet.</p>'));
