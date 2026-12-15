<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — Fashionia</title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:480px;margin-top:48px;">
  <div class="card">
    <h1 style="color:var(--brand-primary);margin-bottom:6px;">Buat Akun Fashionia</h1>
    <p style="color:var(--text-muted);margin-bottom:18px;">Daftar untuk mulai berbelanja.</p>

    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['success'])): ?>
      <div class="alert alert-success"><?= e($data['success']) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <?= csrf_field() ?>
      <div style="margin-bottom:12px;">
        <label>Nama Lengkap</label>
        <input type="text" name="full_name" value="<?= e($data['old']['full_name'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <div style="margin-bottom:12px;">
        <label>Email</label>
        <input type="email" name="email" value="<?= e($data['old']['email'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <div style="margin-bottom:12px;">
        <label>No. Telepon</label>
        <input type="tel" name="phone" value="<?= e($data['old']['phone'] ?? '') ?>" style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <div style="margin-bottom:16px;">
        <label>Password</label>
        <input type="password" name="password" minlength="6" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <button type="submit" class="btn" style="width:100%;">Daftar</button>
    </form>

    <p style="margin-top:16px;font-size:14px;">Sudah punya akun? <a href="login.php">Login di sini</a></p>
  </div>
</main>
</body>
</html>
