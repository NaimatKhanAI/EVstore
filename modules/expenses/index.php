<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Expenses';
$activeModule = 'expenses';

$categoryId = (int) ($_GET['category_id'] ?? 0);
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$conditions = [];
$params = [];
if ($categoryId) { $conditions[] = 'e.category_id = ?'; $params[] = $categoryId; }
if ($from !== '') { $conditions[] = 'e.expense_date >= ?'; $params[] = $from; }
if ($to !== '') { $conditions[] = 'e.expense_date <= ?'; $params[] = $to; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(e.amount),0) FROM expenses e $where");
$countStmt->execute($params);
[$total, $totalAmount] = $countStmt->fetch(PDO::FETCH_NUM);

$thisMonthStmt = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())");
$thisMonthTotal = (float) $thisMonthStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT e.*, c.name AS category_name FROM expenses e JOIN expense_categories c ON c.id = e.category_id
     $where ORDER BY e.expense_date DESC, e.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('Record day-to-day expenses by category.') ?></p>
  <div class="d-flex gap-2">
    <a href="<?= BASE_URL ?>/modules/expenses/categories.php" class="btn btn-sm btn-outline-dark"><?= t('Categories') ?></a>
    <a href="<?= BASE_URL ?>/modules/expenses/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Expense') ?></a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-label"><?= t('This Month Total') ?></div><div class="stat-value"><?= money($thisMonthTotal) ?></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-label"><?= t('Filtered Total') ?></div><div class="stat-value"><?= money($totalAmount) ?></div></div></div>
</div>

<div class="card-panel">
  <div class="card-panel-header">
    <form method="get" class="row g-2" style="text-transform:none;font-weight:400;">
      <div class="col-md-3">
        <select name="category_id" class="form-select form-select-sm">
          <option value=""><?= t('All Categories') ?></option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><input type="date" name="from" value="<?= h($from) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><input type="date" name="to" value="<?= h($to) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-2"><button class="btn btn-outline-dark btn-sm w-100"><?= t('Filter') ?></button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th><?= t('Category') ?></th><th><?= t('Description') ?></th><th><?= t('Amount') ?></th><th><?= t('Date') ?></th><th></th></tr></thead>
      <tbody>
        <?php if (!$expenses): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= t('No expenses found.') ?></td></tr><?php endif; ?>
        <?php foreach ($expenses as $e): ?>
          <tr>
            <td><?= h($e['category_name']) ?></td>
            <td><?= h($e['description']) ?: '—' ?></td>
            <td class="table-serial"><?= money($e['amount']) ?></td>
            <td class="table-serial"><?= h(date('d M Y', strtotime($e['expense_date']))) ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-outline-danger"
                data-delete-url="/api/delete_expense.php"
                data-delete-id="<?= (int) $e['id'] ?>"
                data-delete-label="<?= h($e['category_name']) ?>"><?= t('Delete') ?></button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, (int) $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
