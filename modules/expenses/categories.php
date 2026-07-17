<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $errors[] = t('Category name is required.');
    } else {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM expense_categories WHERE name = ?');
        $dup->execute([$name]);
        if ($dup->fetchColumn() > 0) {
            $errors[] = t('This category already exists.');
        } else {
            $pdo->prepare('INSERT INTO expense_categories (name) VALUES (?)')->execute([$name]);
            flash_set('success', t('Category added.'));
            redirect('/modules/expenses/categories.php');
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM expenses e WHERE e.category_id = c.id) AS usage_count
     FROM expense_categories c ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Expense Categories';
$activeModule = 'expenses';
include __DIR__ . '/../../includes/header.php';
?>

<a href="<?= BASE_URL ?>/modules/expenses/index.php" class="text-decoration-none small">&larr; <?= t('Expenses list') ?></a>

<div class="row g-4 mt-1">
  <div class="col-md-5">
    <div class="card-panel p-4">
      <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>
      <form method="post">
        <?= csrf_field() ?>
        <label class="form-label"><?= t('New Category') ?></label>
        <div class="input-group">
          <input type="text" name="name" class="form-control" required>
          <button class="btn text-white" style="background:var(--evs-accent)"><?= t('Add') ?></button>
        </div>
      </form>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card-panel">
      <div class="card-panel-header"><?= t('All Categories') ?></div>
      <table class="table mb-0 align-middle">
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td><?= h($c['name']) ?></td>
              <td class="text-muted small"><?= (int) $c['usage_count'] ?> <?= t('expenses') ?></td>
              <td class="text-end">
                <?php if ((int) $c['usage_count'] === 0): ?>
                  <button class="btn btn-sm btn-outline-danger"
                    data-delete-url="/api/delete_expense_category.php"
                    data-delete-id="<?= (int) $c['id'] ?>"
                    data-delete-label="<?= h($c['name']) ?>"><?= t('Delete') ?></button>
                <?php else: ?>
                  <span class="text-muted small"><?= t('In use') ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
