<?php
$u = require_login();
if (is_post()) {
    if (post('action') === 'remove') {
        q('DELETE FROM dependants WHERE id=? AND user_id=?', [(int) post('id'), $u['id']]);
    } else {
        $dob = post('dob');
        $d = DateTime::createFromFormat('!Y-m-d', $dob);
        if (post('full_name') === '' || post('relation') === '' || !$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) {
            flash('Enter name, relationship and a valid date of birth.', 'bad');
        } else {
            q('INSERT INTO dependants (user_id,full_name,relation,dob) VALUES (?,?,?,?)', [$u['id'], post('full_name'), post('relation'), $dob]);
        }
    }
    redirect('/family');
}
$rows = [];
foreach (q('SELECT * FROM dependants WHERE user_id=? ORDER BY dob', [$u['id']]) as $d) {
    $rows[] = [e($d['full_name']), e($d['relation']), e(age_on($d['dob'])),
        '<form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . e($d['id']) . '"><button class="link" name="action" value="remove">Remove</button></form>'];
}
render('My family', table(['Name', 'Relationship', 'Age', ''], $rows, 'No family members added.')
    . '<h2>Add someone</h2><form method="post" class="box">' . csrf_field()
    . '<label>Name<input name="full_name" required></label><label>Relationship<input name="relation" required></label>'
    . '<label>Date of birth<input type="date" name="dob" required></label><button>Add</button></form>');
