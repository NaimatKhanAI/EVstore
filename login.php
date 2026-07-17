<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/modules/dashboard/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = t('Your session expired, please try again.');
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            redirect('/modules/dashboard/index.php');
        } else {
            $error = t('Incorrect username or password.');
        }
    }
}

$rtl = is_rtl();
$lang = current_lang();
?>
<!doctype html>
<html lang="<?= $lang ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(t('Login')) ?> — EVstore</title>
<?php if ($rtl): ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;600;700&display=swap" rel="stylesheet">
<?php else: ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<?php endif; ?>
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-body d-flex align-items-center justify-content-center <?= $rtl ? 'lang-ur' : '' ?>">
  <form method="post" class="login-card">
    <div class="d-flex justify-content-end mb-2">
      <div class="lang-switch">
        <a href="<?= BASE_URL ?>/set_lang.php?lang=en" class="<?= $lang === 'en' ? 'active' : '' ?>">EN</a>
        <a href="<?= BASE_URL ?>/set_lang.php?lang=ur" class="<?= $lang === 'ur' ? 'active' : '' ?>">اردو</a>
      </div>
    </div>
    <div class="mb-4">
      <div class="app-brand-name"><?= t('EVstore') ?></div>
      <div class="text-muted"><?= t('Bike Showroom Management System') ?></div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <?= csrf_field() ?>

    <div class="mb-3">
      <label class="form-label"><?= t('Username') ?></label>
      <input type="text" name="username" class="form-control" required autofocus>
    </div>
    <div class="mb-4">
      <label class="form-label"><?= t('Password') ?></label>
      <input type="password" name="password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary w-100"><?= t('Login') ?></button>
  </form>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
