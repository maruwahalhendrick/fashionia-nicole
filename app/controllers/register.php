<?php
declare(strict_types=1);

$error = '';
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('register.php');

    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($old['full_name'] === '' || $old['email'] === '' || $password === '') {
        $error = t('auth.register_required_fields');
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = t('auth.register_invalid_email');
    } elseif (strlen($password) < 6) {
        $error = t('auth.register_password_min');
    } else {
        $check = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ?');
        mysqli_stmt_bind_param($check, 's', $old['email']);
        mysqli_stmt_execute($check);
        $exists = mysqli_stmt_get_result($check);

        if ($exists && mysqli_num_rows($exists) > 0) {
            $error = t('auth.register_email_exists');
            mysqli_stmt_close($check);
        } else {
            mysqli_stmt_close($check);
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, 'customer')");
            mysqli_stmt_bind_param($stmt, 'ssss', $old['full_name'], $old['email'], $hashed, $old['phone']);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                $_SESSION['login_prefill_email'] = $old['email'];
                set_flash('success', t('auth.register_success'));
                header('Location: login.php');
                exit();
            }
            $error = t('auth.register_failed');
            mysqli_stmt_close($stmt);
        }
    }
}

return [
    'error' => $error,
    'old' => $old,
    'flashes' => get_flashes(),
];
