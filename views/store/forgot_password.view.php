<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:460px;margin-top:56px;">
  <div class="card">
    <h1 style="color:var(--brand-primary);margin-bottom:12px;">Lupa Password</h1>

    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['message'])): ?>
      <div class="alert alert-success"><?= e($data['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['reset_link'])): ?>
      <p style="margin-bottom:14px;"><a class="btn" href="<?= e($data['reset_link']) ?>">Buka Halaman Reset Password</a></p>
    <?php endif; ?>

    <form method="POST" action="forgot_password.php">
      <?= csrf_field() ?>
      <div style="margin-bottom:14px;">
        <label>Email Terdaftar</label>
        <input type="email" name="email" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <button type="submit" class="btn" style="width:100%;">Kirim Link Reset</button>
    </form>

    <p style="margin-top:16px;font-size:14px;"><a href="login.php">Kembali ke Login</a></p>
  </div>
</main>
</body>
</html>
