<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$categories = $pdo->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();
$errors = [];
$form = ['category_id' => '', 'amount' => '', 'description' => '', 'expense_date' => date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    if ($form['category_id'] === '') $errors[] = t('Select a category.');
    if (!is_numeric($form['amount']) || $form['amount'] <= 0) $errors[] = t('Enter a valid amount.');

    if (!$errors) {
        $i = $pdo->prepare('INSERT INTO expenses (category_id, amount, description, expense_date) VALUES (?,?,?,?)');
        $i->execute([(int) $form['category_id'], $form['amount'], $form['description'], $form['expense_date']]);
        flash_set('success', t('Expense saved.'));
        redirect('/modules/expenses/index.php');
    }
}

$pageTitle = 'New Expense';
$activeModule = 'expenses';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:560px">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Category') ?> <span class="required-star">*</span></label>
        <select name="category_id" class="form-select" required>
          <option value="">— <?= t('Select') ?> —</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $form['category_id'] == $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Amount (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="amount" class="form-control" value="<?= h($form['amount']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Date') ?></label>
        <input type="date" name="expense_date" class="form-control" value="<?= h($form['expense_date']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label"><?= t('Description') ?></label>
        <input type="text" name="description" class="form-control" value="<?= h($form['description']) ?>">
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save') ?></button>
      <a href="<?= BASE_URL ?>/modules/expenses/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
