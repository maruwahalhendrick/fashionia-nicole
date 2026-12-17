<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('auth.login_title')) ?></title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:460px;margin-top:56px;">
  <div class="card">
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px;"><?= language_switcher() ?></div>
    <h1 style="color:var(--brand-primary);margin-bottom:6px;"><?= e(t('auth.login_heading')) ?></h1>
    <p style="color:var(--text-muted);margin-bottom:18px;"><?= e(t('auth.login_sub')) ?></p>

    <?php foreach (($data['flashes'] ?? []) as $flash): ?>
      <div class="alert alert-<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message'] ?? '') ?></div>
    <?php endforeach; ?>
    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <?= csrf_field() ?>
      <div style="margin-bottom:12px;">
        <label><?= e(t('common.email')) ?></label>
        <input type="email" name="email" value="<?= e($data['old']['email'] ?? '') ?>" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <div style="margin-bottom:16px;">
        <label><?= e(t('common.password')) ?></label>
        <input type="password" name="password" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
      </div>
      <button type="submit" class="btn" style="width:100%;"><?= e(t('auth.login_button')) ?></button>
    </form>

    <div style="margin-top:16px;display:flex;justify-content:space-between;font-size:14px;gap:12px;flex-wrap:wrap;">
      <a href="register.php"><?= e(t('auth.create_account')) ?></a>
      <a href="forgot_password.php"><?= e(t('auth.forgot_password')) ?></a>
    </div>
    <p style="margin-top:14px;font-size:14px;"><a href="index.php">&larr; <?= e(t('auth.back_to_store')) ?></a></p>
  </div>
</main>
</body>
</html>
