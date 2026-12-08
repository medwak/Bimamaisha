<?php
$error = '';
if (is_post()) {
    $name = post('full_name'); $email = strtolower(post('email')); $phone = post('phone'); $dob = post('dob');
    $pass = (string) ($_POST['password'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $dob);
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid email.';
    elseif (!preg_match('/^(\+?254|0)[17]\d{8}$/', $phone)) $error = 'Enter a Kenyan mobile number, e.g. 0712345678.';
    elseif (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d') || age_on($dob) < 18 || age_on($dob) > 110) $error = 'Account holders must be adults (18+).';
    elseif (strlen($pass) < 8) $error = 'Password needs at least 8 characters.';
    elseif (q('SELECT 1 FROM users WHERE email=?', [$email])->fetch()) $error = 'That email is already registered.';
    else {
        $id = q('INSERT INTO users (full_name,email,phone,dob,password_hash) VALUES (?,?,?,?,?) RETURNING id',
                [$name, $email, $phone, $dob, password_hash($pass, PASSWORD_DEFAULT)])->fetchColumn();
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        flash('Welcome to BimaMaisha.');
        redirect('/dashboard');
    }
}
$field = fn($label, $n, $type) => "<label>$label<input name=\"$n\" type=\"$type\" required value=\"" . ($type === 'password' ? '' : e(post($n))) . '"></label>';
render('Create account', ($error ? '<p class="flash bad">' . e($error) . '</p>' : '') . '<form method="post" class="box">' . csrf_field()
    . $field('Full name', 'full_name', 'text') . $field('Email', 'email', 'email') . $field('Mobile number', 'phone', 'tel')
    . $field('Date of birth', 'dob', 'date') . $field('Password', 'password', 'password') . '<button>Register</button></form>');
