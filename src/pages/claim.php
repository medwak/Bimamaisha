<?php
$u = require_login();
$id = (int) get('policy');
$p = q('SELECT p.*, pr.name FROM policies p JOIN products pr ON pr.id=p.product_id WHERE p.id=? AND p.user_id=?', [$id, $u['id']])->fetch() ?: not_found();

$error = '';
if (is_post()) {
    $stored = null;
    try {
        $f = $_FILES['document'] ?? null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2_000_000) throw new RuleError('The file must be under 2 MB.');
            $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][mime_content_type($f['tmp_name'])] ?? null;
            if (!$ext) throw new RuleError('Attach a PDF, JPG or PNG.');
            $stored = bin2hex(random_bytes(16)) . ".$ext";
            if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/../../storage/claims/$stored")) throw new RuntimeException('Upload failed');
        }
        file_claim($id, (int) $u['id'], post('date'), post('description'), (float) post('amount'), $stored);
        flash('Claim submitted.');
        redirect('/dashboard');
    } catch (RuleError $ex) {
        if ($stored) @unlink(__DIR__ . "/../../storage/claims/$stored");
        $error = $ex->getMessage();
    }
}
render("Claim on {$p['name']}", ($error ? '<p class="flash bad">' . e($error) . '</p>' : '')
    . '<form method="post" enctype="multipart/form-data" class="box">' . csrf_field()
    . '<label>When did it happen?<input type="date" name="date" max="' . date('Y-m-d') . '" required></label>'
    . '<label>What happened?<textarea name="description" rows="4" required>' . e(post('description')) . '</textarea></label>'
    . '<label>Amount (KES)<input type="number" step="0.01" name="amount" required></label>'
    . '<label>Supporting document (PDF/JPG/PNG, 2 MB)<input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"></label>'
    . '<button>Submit claim</button></form>');
