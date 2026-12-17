<?php
declare(strict_types=1);

$message = '';
$error = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('forgot_password.php');

    $email = trim((string) ($_POST['email'] ?? ''));
    $phoneSubmitted = isset($_POST['phone']) ? trim((string) $_POST['phone']) : null;

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('forgot.invalid_email');
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT user_id, phone, role FROM users WHERE email = ?');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($res && mysqli_num_rows($res) === 1) {
            $user = mysqli_fetch_assoc($res);
            if (($user['role'] ?? '') === 'admin') {
                $error = t('forgot.admin_blocked');
            } elseif ($phoneSubmitted !== null && $phoneSubmitted !== '' && trim((string) ($user['phone'] ?? '')) !== $phoneSubmitted) {
                $error = t('forgot.phone_mismatch');
            } else {
                $token = bin2hex(random_bytes(32));
                $_SESSION['password_reset_user'] = (int) $user['user_id'];
                $_SESSION['password_reset_token'] = $token;
                $_SESSION['password_reset_expires'] = date('Y-m-d H:i:s', time() + 900);
                $message = t('forgot.message');
                $resetLink = 'reset_password.php?token=' . urlencode($token);
            }
        } else {
            $error = t('forgot.email_not_found');
        }
        mysqli_stmt_close($stmt);
    }
}

return [
    'message' => $message,
    'error' => $error,
    'reset_link' => $resetLink,
    'flashes' => get_flashes(),
];
