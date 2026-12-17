<?php
declare(strict_types=1);

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('login.php');

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = t('auth.email_password_required');
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT user_id, full_name, email, password, role FROM users WHERE email = ?');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, (string) $user['password'])) {
                if (($user['role'] ?? '') !== 'admin') {
                    $error = t('auth.use_customer_login');
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['user_id'];
                    $_SESSION['full_name'] = (string) $user['full_name'];
                    $_SESSION['role'] = (string) $user['role'];

                    mysqli_stmt_close($stmt);
                    header('Location: dashboard.php');
                    exit();
                }
            } else {
                $error = t('auth.invalid_credentials');
            }
        } else {
            $error = t('auth.invalid_credentials');
        }
        mysqli_stmt_close($stmt);
    }
}

return [
    'error' => $error,
    'old' => ['email' => $email],
    'flashes' => get_flashes(),
];
