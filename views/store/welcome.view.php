<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(t('welcome.title')) ?></title>
  <link rel="stylesheet" href="assets/css/store.css">
</head>
<body>
<main class="container" style="max-width:900px;margin-top:48px;">
  <div class="card">
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px;"><?= language_switcher() ?></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;align-items:center;">
      <div>
        <img src="img/fashionia_welcome_banner.png" alt="Fashionia" style="width:100%;border-radius:12px;object-fit:cover;max-height:320px;">
      </div>
      <div>
        <h1 style="color:var(--brand-primary);margin-bottom:10px;">Fashionia</h1>
        <p style="color:var(--text-muted);margin-bottom:20px;"><?= e(t('welcome.tagline')) ?></p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
          <a class="btn" href="login.php"><?= e(t('welcome.login')) ?></a>
          <a class="btn btn-secondary" href="register.php"><?= e(t('welcome.create_account')) ?></a>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
