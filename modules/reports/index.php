<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Reports';
$activeModule = 'reports';

$range = $_GET['range'] ?? 'this_month';
$customFrom = trim($_GET['from'] ?? '');
$customTo = trim($_GET['to'] ?? '');

switch ($range) {
    case 'last_month':
        $from = date('Y-m-01', strtotime('first day of last month'));
        $to = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'custom':
        $from = $customFrom !== '' ? $customFrom : date('Y-m-01');
        $to = $customTo !== '' ? $customTo : date('Y-m-d');
        break;
    case 'this_month':
    default:
        $from = date('Y-m-01');
        $to = date('Y-m-d');
        break;
}

$salesStmt = $pdo->prepare(
    "SELECT COUNT(*), COALESCE(SUM(sale_price),0), COALESCE(SUM(profit),0)
     FROM sales WHERE sale_date BETWEEN ? AND ?"
);
$salesStmt->execute([$from, $to]);
[$salesCount, $netSales, $totalProfit] = $salesStmt->fetch(PDO::FETCH_NUM);

$costStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(b.purchase_price),0) FROM sales s JOIN bikes b ON b.id = s.bike_id WHERE s.sale_date BETWEEN ? AND ?"
);
$costStmt->execute([$from, $to]);
$totalCost = (float) $costStmt->fetchColumn();

$expenseStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
$expenseStmt->execute([$from, $to]);
$totalExpenses = (float) $expenseStmt->fetchColumn();

$netProfitLoss = (float) $totalProfit - $totalExpenses;
$receivables = total_receivables($pdo);

$categoryBreakdownStmt = $pdo->prepare(
    "SELECT c.name, COALESCE(SUM(e.amount),0) AS total FROM expense_categories c
     LEFT JOIN expenses e ON e.category_id = c.id AND e.expense_date BETWEEN ? AND ?
     GROUP BY c.id ORDER BY total DESC"
);
$categoryBreakdownStmt->execute([$from, $to]);
$categoryBreakdown = $categoryBreakdownStmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <form method="get" class="d-flex align-items-center gap-2 flex-wrap">
    <select name="range" id="range-select" class="form-select form-select-sm" style="width:160px" onchange="document.getElementById('custom-dates').style.display = this.value === 'custom' ? 'flex' : 'none'; if (this.value !== 'custom') this.form.submit();">
      <option value="this_month" <?= $range === 'this_month' ? 'selected' : '' ?>><?= t('This Month') ?></option>
      <option value="last_month" <?= $range === 'last_month' ? 'selected' : '' ?>><?= t('Last Month') ?></option>
      <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>><?= t('Custom Range') ?></option>
    </select>
    <div id="custom-dates" class="d-flex align-items-center gap-2" style="display:<?= $range === 'custom' ? 'flex' : 'none' ?>">
      <input type="date" name="from" value="<?= h($from) ?>" class="form-control form-control-sm">
      <span class="text-muted"><?= t('to') ?></span>
      <input type="date" name="to" value="<?= h($to) ?>" class="form-control form-control-sm">
      <button class="btn btn-sm btn-outline-dark"><?= t('Apply') ?></button>
    </div>
  </form>
  <button onclick="window.print()" class="btn btn-sm btn-outline-dark"><?= t('Print / Export') ?></button>
</div>

<div class="mb-3">
  <span class="text-muted"><?= t('Report Period') ?>:</span> <strong><?= h(date('d M Y', strtotime($from))) ?> — <?= h(date('d M Y', strtotime($to))) ?></strong>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label"><?= t('Net Sales') ?></div><div class="stat-value"><?= money($netSales) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label"><?= t('Total Cost (Stock)') ?></div><div class="stat-value"><?= money($totalCost) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card stat-good"><div class="stat-label"><?= t('Total Profit') ?></div><div class="stat-value"><?= money($totalProfit) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card stat-bad"><div class="stat-label"><?= t('Total Expenses') ?></div><div class="stat-value"><?= money($totalExpenses) ?></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-6">
    <div class="stat-card <?= $netProfitLoss >= 0 ? 'stat-good' : 'stat-bad' ?>">
      <div class="stat-label"><?= t('Net Profit / Loss (Profit − Expenses)') ?></div>
      <div class="stat-value" style="font-size:2rem"><?= money($netProfitLoss) ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-6">
    <div class="stat-card stat-bad">
      <div class="stat-label"><?= t('Total Receivables (All Active Installments)') ?></div>
      <div class="stat-value" style="font-size:2rem"><?= money($receivables) ?></div>
    </div>
  </div>
</div>

<div class="card-panel">
  <div class="card-panel-header"><?= t('Expense Breakdown by Category') ?></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead class="table-light"><tr><th><?= t('Category') ?></th><th class="text-end"><?= t('Amount') ?></th></tr></thead>
      <tbody>
        <?php foreach ($categoryBreakdown as $c): ?>
          <tr><td><?= h($c['name']) ?></td><td class="table-serial text-end"><?= money($c['total']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<p class="text-muted small mt-3"><?= (int) $salesCount ?> <?= t('sales occurred in this period.') ?></p>

<style>
  @media print {
    .app-sidebar, .app-topbar, .no-print { display: none !important; }
    .app-content { padding: 0 !important; }
    body { background: #fff !important; }
  }
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
