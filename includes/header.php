<?php
// Expects $pageTitle and optionally $activeModule to be set by the including page.
$pageTitle = $pageTitle ?? 'EVstore';
$user = current_user();
$flash = flash_get();
$rtl = is_rtl();
$lang = current_lang();
?>
<!doctype html>
<html lang="<?= $lang ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(t($pageTitle)) ?> — EVstore</title>
<?php if ($rtl): ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;600;700&display=swap" rel="stylesheet">
<?php else: ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<?php endif; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $rtl ? 'lang-ur' : '' ?>">
<div class="app-shell d-flex">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="app-main flex-grow-1">
  <header class="app-topbar d-flex align-items-center justify-content-between px-4">
    <h1 class="h5 mb-0 fw-semibold"><?= h(t($pageTitle)) ?></h1>
    <div class="d-flex align-items-center gap-3">
      <div class="lang-switch">
        <a href="<?= BASE_URL ?>/set_lang.php?lang=en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        <a href="<?= BASE_URL ?>/set_lang.php?lang=ur" class="<?= $lang === 'ur' ? 'active' : '' ?>">اردو</a>
      </div>
      <div class="text-end">
        <div class="fw-semibold small"><?= h($user['full_name'] ?? '') ?></div>
        <div class="text-muted small text-uppercase"><?= h($user['role'] ?? '') ?></div>
      </div>
      <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-secondary btn-sm"><?= t('Logout') ?></a>
    </div>
  </header>
  <main class="app-content p-4">
    <?php if ($flash): ?>
      <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= h(t($flash['message'])) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
