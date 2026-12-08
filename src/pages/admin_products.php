<?php
require_admin();
if (is_post()) {
    $base = (float) post('base'); $min = (float) post('min_premium'); $wait = (int) post('waiting_days');
    if ($base <= 0 || $min < 0 || $wait < 0) {
        flash('Rate must be above zero; the others cannot be negative.', 'bad');
    } else {
        q('UPDATE products SET base=?, min_premium=?, waiting_days=?, active=? WHERE id=?',
          [$base, $min, $wait, post('active') === '1', (int) post('id')]);
        flash('Product saved. Existing policies keep their price.');
    }
    redirect('/admin/products');
}
$rows = [];
foreach (q('SELECT * FROM products ORDER BY id') as $p) {
    $f = 'f' . $p['id'];
    $rows[] = [e($p['name']), e($p['kind']),
        "<input form=\"$f\" type=\"number\" step=\"any\" name=\"base\" value=\"" . e((float) $p['base']) . '">',
        "<input form=\"$f\" type=\"number\" step=\"any\" name=\"min_premium\" value=\"" . e((float) $p['min_premium']) . '">',
        "<input form=\"$f\" type=\"number\" name=\"waiting_days\" value=\"" . e($p['waiting_days']) . '">',
        "<input form=\"$f\" type=\"checkbox\" name=\"active\" value=\"1\"" . ($p['active'] ? ' checked' : '') . '>',
        "<form id=\"$f\" method=\"post\">" . csrf_field() . '<input type="hidden" name="id" value="' . e($p['id']) . '"><button>Save</button></form>'];
}
render('Products and rates', '<p class="muted">Base: % of cover for "rate", yearly price for "flat", minimum monthly saving for "savings".</p>'
    . table(['Product', 'Kind', 'Base', 'Min premium', 'Waiting days', 'Active', ''], $rows));
