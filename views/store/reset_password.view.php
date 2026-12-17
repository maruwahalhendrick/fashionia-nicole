<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('reset.title')) ?></title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:460px;margin-top:56px;">
  <div class="card">
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px;"><?= language_switcher() ?></div>
    <h1 style="color:var(--brand-primary);margin-bottom:12px;"><?= e(t('reset.heading')) ?></h1>

    <?php if (!empty($data['error'])): ?>
      <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($data['success'])): ?>
      <div class="alert alert-success"><?= e($data['success']) ?></div>
      <a class="btn" href="login.php"><?= e(t('reset.to_login')) ?></a>
    <?php elseif (!empty($data['valid_token'])): ?>
      <form method="POST" action="">
        <?= csrf_field() ?>
        <div style="margin-bottom:12px;">
          <label><?= e(t('reset.new_password')) ?></label>
          <input type="password" name="password" minlength="6" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
        </div>
        <div style="margin-bottom:16px;">
          <label><?= e(t('reset.confirm_password')) ?></label>
          <input type="password" name="confirm_password" minlength="6" required style="width:100%;padding:10px;border:1px solid var(--border);border-radius:6px;margin-top:4px;">
        </div>
        <button type="submit" class="btn" style="width:100%;"><?= e(t('reset.submit')) ?></button>
      </form>
    <?php else: ?>
      <div class="alert alert-error"><?= e(t('reset.invalid_token')) ?></div>
      <a class="btn" href="forgot_password.php"><?= e(t('reset.request_new')) ?></a>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
