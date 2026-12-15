<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:460px;margin-top:56px;">
  <div class="card">
    <h1 style="color:var(--brand-primary);margin-bottom:6px;">Login Fashionia</h1>
    <p style="color:var(--text-muted);margin-bottom:18px;">Masuk ke akun customer atau admin Anda.</p>

    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <?= csrf_field() ?>
      <div style="margin-bottom:12px;">
        <label>Email</label>
        <input type="email" name="email" value="<?= e($data['old']['email'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <div style="margin-bottom:16px;">
        <label>Password</label>
        <input type="password" name="password" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <button type="submit" class="btn" style="width:100%;">Login</button>
    </form>

    <div style="margin-top:16px;display:flex;justify-content:space-between;font-size:14px;">
      <a href="register.php">Buat akun baru</a>
      <a href="forgot_password.php">Lupa password?</a>
    </div>
  </div>
</main>
</body>
</html>
