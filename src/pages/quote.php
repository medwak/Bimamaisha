<?php
$p = q('SELECT * FROM products WHERE code=? AND active', [get('code')])->fetch() ?: not_found();
$u = user();
$savings = $p['kind'] === 'savings';

$age = $u ? age_on($u['dob']) : (int) (post('age') ?: max(30, $p['min_age']));
$sum = (float) (post('sum') ?: ($savings ? $p['base'] : $p['min_sum']));
$freq = post('frequency') ?: 'monthly';
$smoker = post('smoker') === '1';
$deps = (int) post('dependants');
$subject = mb_substr(post('subject'), 0, 120);

$result = '';
if (is_post()) {
    try {
        $qt = quote($p, $age, $sum, $freq, $smoker, $deps);
        if (post('action') === 'buy') {
            require_login();
            $id = q('INSERT INTO policies (user_id,product_id,sum_insured,premium,frequency,smoker,dependants,subject)
                     VALUES (?,?,?,?,?,?,?,?) RETURNING id',
                [$u['id'], $p['id'], $qt['sum'], $qt['premium'], $freq, $smoker, $p['family_rated'] ? $deps : 0, $subject])->fetchColumn();
            flash('Policy created. Cover starts once the first premium is paid.');
            redirect("/policy?id=$id");
        }
        $per = $freq === 'monthly' ? 'month' : 'year';
        $result = '<div class="box quote"><h2>' . money($qt['premium']) . " a $per</h2>"
            . ($savings ? '<p>Your contribution.</p>' : '<p>Plus levies ' . money($qt['levies']) . ' each payment and stamp duty ' . money($qt['stamp']) . ' on the first.</p>')
            . ($p['waiting_days'] ? '<p>Waiting period: ' . e($p['waiting_days']) . ' days before claims count.</p>' : '') . '</div>';
    } catch (RuleError $ex) {
        $result = '<p class="flash bad">' . e($ex->getMessage()) . '</p>';
    }
}

$form = '<form method="post" class="box">' . csrf_field();
if (!$u) $form .= '<label>Your age<input type="number" name="age" value="' . e($age) . '" required></label>';
if ($savings) {
    $form .= '<label>Monthly contribution (KES)<input type="number" name="sum" value="' . e($sum) . '" required></label>';
} elseif ((float) $p['min_sum'] === (float) $p['max_sum']) {
    $form .= '<p>Cover: <b>' . money($p['min_sum']) . '</b></p><input type="hidden" name="sum" value="' . e((float) $p['min_sum']) . '">';
} else {
    $form .= '<label>Cover amount (KES ' . number_format((float) $p['min_sum']) . ' – ' . number_format((float) $p['max_sum']) . ')<input type="number" name="sum" value="' . e($sum) . '" required></label>';
}
$form .= '<label>Pay<select name="frequency"><option value="monthly">Monthly</option><option value="annual"' . ($freq === 'annual' ? ' selected' : '') . '>Yearly</option></select></label>';
if ($p['smoker_rated']) $form .= '<label class="check"><input type="checkbox" name="smoker" value="1"' . ($smoker ? ' checked' : '') . '> I smoke</label>';
if ($p['family_rated']) $form .= '<label>Extra people covered<input type="number" name="dependants" min="0" max="10" value="' . e($deps) . '"></label>';
$form .= '<label>What is insured? (name, number plate, address, trip — optional)<input name="subject" maxlength="120" value="' . e($subject) . '"></label>';
$form .= '<div class="row"><button name="action" value="quote">Get price</button>'
       . ($u ? '<button name="action" value="buy" class="alt">Buy</button>' : '<a href="/register">Register to buy</a>') . '</div></form>';

render($p['name'], '<p class="lead">' . e($p['description']) . '</p>' . $result . $form);
