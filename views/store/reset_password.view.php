<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:460px;margin-top:56px;">
  <div class="card">
    <h1 style="color:var(--brand-primary);margin-bottom:12px;">Reset Password</h1>

    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['success'])): ?>
      <div class="alert alert-success"><?= e($data['success']) ?></div>
      <a class="btn" href="login.php">Ke Halaman Login</a>
    <?php elseif (!empty($data['valid_token'])): ?>
      <form method="POST" action="">
        <?= csrf_field() ?>
        <div style="margin-bottom:12px;">
          <label>Password Baru</label>
          <input type="password" name="password" minlength="6" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
        </div>
        <div style="margin-bottom:16px;">
          <label>Konfirmasi Password</label>
          <input type="password" name="confirm_password" minlength="6" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
        </div>
        <button type="submit" class="btn" style="width:100%;">Simpan Password Baru</button>
      </form>
    <?php else: ?>
      <div class="alert alert-error">Token reset password tidak valid atau sudah kedaluwarsa.</div>
      <a class="btn" href="forgot_password.php">Minta Link Baru</a>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
