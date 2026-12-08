<?php
$u = require_login();
$id = (int) get('id');
$load = fn() => q('SELECT p.*, pr.name, pr.kind, pr.waiting_days FROM policies p JOIN products pr ON pr.id=p.product_id
                   WHERE p.id=? AND p.user_id=?', [$id, $u['id']])->fetch();
$p = $load() ?: not_found();

if (is_post()) {
    try {
        switch (post('action')) {
            case 'pay':
                pay_policy($id, (int) $u['id'], post('reference'));
                flash('Payment recorded.');
                break;
            case 'beneficiary':
                tx(function () use ($id) {
                    q('SELECT id FROM policies WHERE id=? FOR UPDATE', [$id]);
                    $share = (int) post('share');
                    $total = (int) q('SELECT COALESCE(SUM(share),0) FROM beneficiaries WHERE policy_id=?', [$id])->fetchColumn();
                    if (post('full_name') === '' || post('relation') === '') throw new RuleError('Enter name and relationship.');
                    if ($share < 1 || $total + $share > 100) throw new RuleError('Shares must add up to no more than 100%. Left: ' . (100 - $total) . '%.');
                    q('INSERT INTO beneficiaries (policy_id,full_name,relation,share) VALUES (?,?,?,?)', [$id, post('full_name'), post('relation'), $share]);
                });
                flash('Beneficiary added.');
                break;
            case 'remove':
                q('DELETE FROM beneficiaries WHERE id=? AND policy_id=?', [(int) post('beneficiary_id'), $id]);
                break;
            case 'cancel':
                q("UPDATE policies SET status='cancelled' WHERE id=?", [$id]);
                flash('Policy cancelled.');
                break;
        }
    } catch (RuleError $ex) {
        flash($ex->getMessage(), 'bad');
    }
    redirect("/policy?id=$id");
}

$savings = $p['kind'] === 'savings';
$body = '<p>' . badge($p['status']) . ' ' . ($p['subject'] ? e($p['subject']) . ' · ' : '')
      . ($savings ? '' : 'Cover ' . money($p['sum_insured']) . ' · left ' . money(cover_left($id, (float) $p['sum_insured'])) . ' · ')
      . money($p['premium']) . ' ' . e($p['frequency']) . ' · paid up to ' . e($p['paid_until'] ?? 'not yet paid') . '</p>';
if ($savings) {
    $total = q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE policy_id=?', [$id])->fetchColumn();
    $body .= '<p class="lead">Contributed so far: ' . money($total) . '</p>';
}
if ($p['status'] !== 'cancelled') {
    $body .= '<h2>Pay premium</h2><form method="post" class="box">' . csrf_field()
           . '<p class="muted">Simulated M-Pesa: type any new code such as TEST123456. No money moves.</p>'
           . '<label>Transaction code<input name="reference" required></label><button name="action" value="pay">Record payment</button></form>';
    if (!$savings && $p['start_date']) $body .= '<p><a class="button" href="/claim?policy=' . $id . '">File a claim</a></p>';
}

$rows = [];
foreach (q('SELECT * FROM beneficiaries WHERE policy_id=? ORDER BY id', [$id]) as $b) {
    $rows[] = [e($b['full_name']), e($b['relation']), e($b['share']) . '%',
        '<form method="post">' . csrf_field() . '<input type="hidden" name="beneficiary_id" value="' . e($b['id']) . '"><button class="link" name="action" value="remove">Remove</button></form>'];
}
$body .= '<h2>Beneficiaries</h2>' . table(['Name', 'Relationship', 'Share', ''], $rows, 'None named yet.')
       . '<form method="post" class="box">' . csrf_field() . '<label>Name<input name="full_name" required></label><label>Relationship<input name="relation" required></label>'
       . '<label>Share %<input type="number" name="share" min="1" max="100" required></label><button name="action" value="beneficiary">Add</button></form>';

$pays = [];
foreach (q('SELECT * FROM payments WHERE policy_id=? ORDER BY id DESC', [$id]) as $x) {
    $pays[] = [e($x['reference']), money($x['amount']), e($x['period_start']) . ' to ' . e($x['period_end'])];
}
$body .= '<h2>Payments</h2>' . table(['Code', 'Amount (with levies)', 'Period'], $pays);
if ($p['status'] !== 'cancelled') {
    $body .= '<form method="post" onsubmit="return confirm(\'Cancel this policy?\')">' . csrf_field() . '<button class="link" name="action" value="cancel">Cancel policy</button></form>';
}
render("Policy #$id · {$p['name']}", $body);
