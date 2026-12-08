<?php
$error = '';
if (is_post()) {
    // Simple per-session throttle; use a per-IP/account limit in production.
    if (($_SESSION['fails'] ?? 0) >= 5 && time() - ($_SESSION['failed_at'] ?? 0) < 300) {
        $error = 'Too many attempts. Wait five minutes.';
    } else {
        $u = q('SELECT * FROM users WHERE email=?', [strtolower(post('email'))])->fetch();
        if ($u && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['id'];
            unset($_SESSION['fails']);
            redirect($u['role'] === 'admin' ? '/admin' : '/dashboard');
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        $_SESSION['failed_at'] = time();
        $error = 'Wrong email or password.';
    }
}
render('Log in', ($error ? '<p class="flash bad">' . e($error) . '</p>' : '') . '<form method="post" class="box">' . csrf_field()
    . '<label>Email<input name="email" type="email" required></label><label>Password<input name="password" type="password" required></label>'
    . '<button>Log in</button></form>');
