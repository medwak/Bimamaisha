<?php
require_admin();
if (is_post()) {
    try {
        decide_claim((int) post('claim_id'), post('action'), (float) post('approved'), post('note'));
        flash('Claim updated.');
    } catch (RuleError $ex) {
        flash($ex->getMessage(), 'bad');
    }
    redirect('/admin');
}
$s = q("SELECT (SELECT count(*) FROM users WHERE role='customer') customers,
        (SELECT count(*) FROM policies WHERE status='active') active,
        (SELECT COALESCE(SUM(amount-levies),0) FROM payments pm JOIN policies p ON p.id=pm.policy_id JOIN products pr ON pr.id=p.product_id WHERE pr.kind<>'savings') premiums,
        (SELECT COALESCE(SUM(amount),0) FROM payments pm JOIN policies p ON p.id=pm.policy_id JOIN products pr ON pr.id=p.product_id WHERE pr.kind='savings') savings,
        (SELECT COALESCE(SUM(approved),0) FROM claims WHERE status='paid') claims_paid")->fetch();
$body = '<p><a href="/admin/products">Manage products and rates</a></p><div class="grid">';
foreach (['Customers' => $s['customers'], 'Active policies' => $s['active'], 'Premiums collected' => money($s['premiums']),
          'Savings held' => money($s['savings']), 'Claims paid' => money($s['claims_paid'])] as $k => $v) {
    $body .= '<div class="card"><small>' . e($k) . '</small><h3>' . e($v) . '</h3></div>';
}
$body .= '</div><h2>Open claims</h2>';
$open = q("SELECT c.*, u.full_name, pr.name FROM claims c JOIN policies p ON p.id=c.policy_id JOIN users u ON u.id=p.user_id
           JOIN products pr ON pr.id=p.product_id WHERE c.status IN ('submitted','approved') ORDER BY c.id")->fetchAll();
if (!$open) $body .= '<p class="muted">No claims waiting.</p>';
foreach ($open as $c) {
    $body .= '<form method="post" class="box wide">' . csrf_field() . '<input type="hidden" name="claim_id" value="' . e($c['id']) . '">'
           . '<h3>#' . e($c['id']) . ' · ' . e($c['full_name']) . ' · ' . e($c['name']) . ' ' . badge($c['status']) . '</h3>'
           . '<p>' . e($c['incident_date']) . ': ' . e($c['description']) . '</p><p>Asked: <b>' . money($c['amount']) . '</b>'
           . ($c['document'] ? ' · <a href="/document?claim=' . e($c['id']) . '">Document</a>' : '') . '</p>';
    if ($c['status'] === 'submitted') {
        $body .= '<label>Approve amount<input type="number" step="0.01" name="approved" value="' . e($c['amount']) . '"></label>'
               . '<label>Note / reason<input name="note"></label><div class="row"><button name="action" value="approved">Approve</button>'
               . '<button class="alt" name="action" value="rejected">Reject</button></div>';
    } else {
        $body .= '<p>Approved: ' . money($c['approved']) . '</p><button name="action" value="paid">Mark paid</button>';
    }
    $body .= '</form>';
}
render('Admin', $body);
