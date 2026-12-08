<?php
declare(strict_types=1);

function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function money(mixed $v): string { return 'KES ' . number_format((float) $v, 2); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function redirect(string $to): never { header("Location: $to"); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function not_found(): never { http_response_code(404); render('Not found', '<p>That page does not exist.</p>'); exit; }

function user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? (q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null) : null;
    }
    return $u;
}
function require_login(): array { return user() ?? redirect('/login'); }
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') not_found();
    return $u;
}

function badge(string $status): string { return '<span class="badge ' . e($status) . '">' . e($status) . '</span>'; }

function table(array $head, array $rows, string $empty = 'Nothing yet.'): string {
    if (!$rows) return '<p class="muted">' . e($empty) . '</p>';
    $h = '<div class="scroll"><table><tr>';
    foreach ($head as $c) $h .= '<th>' . e($c) . '</th>';
    foreach ($rows as $r) $h .= '</tr><tr><td>' . implode('</td><td>', $r) . '</td>';
    return $h . '</tr></table></div>';
}

function render(string $title, string $body): void {
    $u = user();
    $nav = '<a href="/">Products</a><a href="/advisor">What do I need?</a><a href="/retirement">Retirement</a>';
    if ($u) {
        $nav .= '<a href="/dashboard">My cover</a><a href="/family">Family</a>';
        if ($u['role'] === 'admin') $nav .= '<a href="/admin">Admin</a>';
        $nav .= '<form method="post" action="/logout">' . csrf_field() . '<button class="link">Log out</button></form>';
    } else {
        $nav .= '<a href="/login">Log in</a><a href="/register">Register</a>';
    }
    $flash = '';
    if (isset($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        $flash = '<p class="flash ' . e($t) . '">' . e($m) . '</p>';
        unset($_SESSION['flash']);
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($title) . ' · BimaMaisha</title><link rel="stylesheet" href="/style.css"></head><body>'
       . '<header><a class="brand" href="/">Bima<b>Maisha</b></a><nav>' . $nav . '</nav></header>'
       . '<main>' . $flash . '<h1>' . e($title) . '</h1>' . $body . '</main>'
       . '<footer>Demonstration system. Prices are samples and payments are simulated.</footer></body></html>';
}
