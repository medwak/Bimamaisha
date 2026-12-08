<?php
$u = require_login();
$c = q('SELECT c.document, p.user_id FROM claims c JOIN policies p ON p.id=c.policy_id WHERE c.id=?', [(int) get('claim')])->fetch();
if (!$c || !$c['document'] || ($u['role'] !== 'admin' && $c['user_id'] !== $u['id'])) not_found();
$file = __DIR__ . '/../../storage/claims/' . basename($c['document']);
if (!is_file($file)) not_found();
header('Content-Type: ' . mime_content_type($file));
header('Content-Disposition: attachment; filename="claim-document.' . pathinfo($file, PATHINFO_EXTENSION) . '"');
readfile($file);
