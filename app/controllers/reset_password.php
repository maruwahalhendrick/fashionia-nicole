<?php
declare(strict_types=1);

$token = (string) ($_GET['token'] ?? '');
$error = '';
$success = '';
$validToken = $token !== ''
    && isset($_SESSION['password_reset_token'], $_SESSION['password_reset_user'], $_SESSION['password_reset_expires'])
    && hash_equals((string) $_SESSION['password_reset_token'], $token)
    && strtotime((string) $_SESSION['password_reset_expires']) >= time();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    verify_csrf_or_redirect('reset_password.php?token=' . urlencode($token));

    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $userId = (int) $_SESSION['password_reset_user'];
        $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE user_id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $hashed, $userId);
        if (mysqli_stmt_execute($stmt)) {
            unset($_SESSION['password_reset_user'], $_SESSION['password_reset_token'], $_SESSION['password_reset_expires']);
            $success = 'Password berhasil diperbarui. Silakan login.';
            $validToken = false;
        } else {
            $error = 'Gagal memperbarui password.';
        }
        mysqli_stmt_close($stmt);
    }
}

return [
    'valid_token' => $validToken,
    'error' => $error,
    'success' => $success,
    'flashes' => get_flashes(),
];
