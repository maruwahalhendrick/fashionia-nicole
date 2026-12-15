<?php
declare(strict_types=1);

$error = '';
$success = '';
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('register.php');

    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($old['full_name'] === '' || $old['email'] === '' || $password === '') {
        $error = 'Mohon lengkapi seluruh kolom wajib.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $check = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ?');
        mysqli_stmt_bind_param($check, 's', $old['email']);
        mysqli_stmt_execute($check);
        $exists = mysqli_stmt_get_result($check);

        if ($exists && mysqli_num_rows($exists) > 0) {
            $error = 'Email sudah terdaftar.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, 'customer')");
            mysqli_stmt_bind_param($stmt, 'ssss', $old['full_name'], $old['email'], $hashed, $old['phone']);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Registrasi berhasil! Silakan login.';
                $old = ['full_name' => '', 'email' => '', 'phone' => ''];
            } else {
                $error = 'Registrasi gagal. Silakan coba lagi.';
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check);
    }
}

return [
    'error' => $error,
    'success' => $success,
    'old' => $old,
    'flashes' => get_flashes(),
];
