<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Dashboard';
$activeModule = 'dashboard';

$inStockCount = (int) $pdo->query("SELECT COUNT(*) FROM bikes WHERE status = 'in_stock'")->fetchColumn();
$soldCount = (int) $pdo->query("SELECT COUNT(*) FROM bikes WHERE status = 'sold'")->fetchColumn();

$salesThisMonthStmt = $pdo->query(
    "SELECT COUNT(*), COALESCE(SUM(sale_price),0), COALESCE(SUM(profit),0) FROM sales
     WHERE YEAR(sale_date) = YEAR(CURDATE()) AND MONTH(sale_date) = MONTH(CURDATE())"
);
[$salesCountMonth, $salesTotalMonth, $profitTotalMonth] = $salesThisMonthStmt->fetch(PDO::FETCH_NUM);

$expensesThisMonth = (float) $pdo->query(
    "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())"
)->fetchColumn();

$netProfitMonth = (float) $profitTotalMonth - $expensesThisMonth;
$receivables = total_receivables($pdo);
$activeInstallmentCount = (int) $pdo->query("SELECT COUNT(*) FROM installments WHERE status = 'active'")->fetchColumn();
$overdueCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM installment_payments WHERE status != 'paid' AND due_date < CURDATE()"
)->fetchColumn();
$activeWorkerCount = (int) $pdo->query("SELECT COUNT(*) FROM workers WHERE status = 'active'")->fetchColumn();

// Last 6 months trend (sales revenue + profit + expenses)
$trendLabels = [];
$trendSales = [];
$trendProfit = [];
$trendExpenses = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i month");
    $y = (int) date('Y', $ts);
    $m = (int) date('n', $ts);
    $trendLabels[] = date('M', $ts);

    $sStmt = $pdo->prepare('SELECT COALESCE(SUM(sale_price),0), COALESCE(SUM(profit),0) FROM sales WHERE YEAR(sale_date)=? AND MONTH(sale_date)=?');
    $sStmt->execute([$y, $m]);
    [$sTotal, $pTotal] = $sStmt->fetch(PDO::FETCH_NUM);
    $trendSales[] = (float) $sTotal;
    $trendProfit[] = (float) $pTotal;

    $eStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date)=? AND MONTH(expense_date)=?');
    $eStmt->execute([$y, $m]);
    $trendExpenses[] = (float) $eStmt->fetchColumn();
}

$recentSales = $pdo->query(
    "SELECT s.sale_no, s.sale_price, s.sale_date, s.sale_type, c.full_name AS customer_name, b.brand, b.model_name
     FROM sales s JOIN customers c ON c.id = s.customer_id JOIN bikes b ON b.id = s.bike_id
     ORDER BY s.id DESC LIMIT 8"
)->fetchAll();

$overdueInstallments = $pdo->query(
    "SELECT ip.due_date, ip.id, c.full_name AS customer_name, c.serial_no, i.monthly_installment_amount, DATEDIFF(CURDATE(), ip.due_date) AS days_overdue
     FROM installment_payments ip
     JOIN installments i ON i.id = ip.installment_id
     JOIN sales s ON s.id = i.sale_id
     JOIN customers c ON c.id = s.customer_id
     WHERE ip.status != 'paid' AND ip.due_date < CURDATE()
     ORDER BY ip.due_date ASC LIMIT 5"
)->fetchAll();

$user = current_user();
$today = date('l, d F Y');

include __DIR__ . '/../../includes/header.php';
?>

<div class="dash-welcome d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
  <div>
    <div class="dash-welcome-title"><?= t('Welcome back') ?>, <?= h($user['full_name'] ?? '') ?></div>
    <div class="dash-welcome-date"><?= h($today) ?></div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= BASE_URL ?>/modules/sales/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)"><i class="bi bi-plus-lg"></i> <?= t('New Sale') ?></a>
    <a href="<?= BASE_URL ?>/modules/purchases/add.php" class="btn btn-sm btn-outline-dark"><i class="bi bi-plus-lg"></i> <?= t('New Purchase') ?></a>
    <a href="<?= BASE_URL ?>/modules/customers/add.php" class="btn btn-sm btn-outline-dark"><i class="bi bi-plus-lg"></i> <?= t('New Customer') ?></a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-top"><i class="bi bi-bicycle stat-icon"></i><div class="stat-label"><?= t('Bikes In Stock') ?></div></div>
      <div class="stat-value"><?= $inStockCount ?></div>
      <div class="stat-sub"><?= $soldCount ?> <?= t('sold total') ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-card-top"><i class="bi bi-cash-coin stat-icon"></i><div class="stat-label"><?= t('Sales This Month') ?></div></div>
      <div class="stat-value"><?= money($salesTotalMonth) ?></div>
      <div class="stat-sub"><?= (int) $salesCountMonth ?> <?= t('sales') ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card <?= $netProfitMonth >= 0 ? 'stat-good' : 'stat-bad' ?>">
      <div class="stat-card-top"><i class="bi bi-graph-up-arrow stat-icon"></i><div class="stat-label"><?= t('Net Profit This Month') ?></div></div>
      <div class="stat-value"><?= money($netProfitMonth) ?></div>
      <div class="stat-sub"><?= t('after expenses') ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card stat-bad">
      <div class="stat-card-top"><i class="bi bi-hourglass-split stat-icon"></i><div class="stat-label"><?= t('Total Receivables') ?></div></div>
      <div class="stat-value"><?= money($receivables) ?></div>
      <div class="stat-sub"><?= $activeInstallmentCount ?> <?= t('active plans') ?><?= $overdueCount > 0 ? ' · <span class="text-danger">' . $overdueCount . ' ' . t('overdue') . '</span>' : '' ?></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card-panel">
      <div class="card-panel-header d-flex justify-content-between align-items-center">
        <span><?= t('Monthly Sales Trend') ?></span>
        <span class="text-muted small text-normal fw-normal text-lowercase"><?= t('last 6 months') ?></span>
      </div>
      <div class="p-3"><canvas id="salesTrendChart" height="90"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card-panel">
      <div class="card-panel-header"><?= t('Stock Status') ?></div>
      <div class="p-3"><canvas id="stockPieChart" height="180"></canvas></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card-panel">
      <div class="card-panel-header"><?= t('Profit vs Expense') ?></div>
      <div class="p-3"><canvas id="profitExpenseChart" height="90"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card-panel h-100">
      <div class="card-panel-header"><?= t('This Month Expenses') ?></div>
      <div class="p-4 text-center d-flex flex-column justify-content-center h-100">
        <div class="stat-value" style="font-size:2rem"><?= money($expensesThisMonth) ?></div>
        <div class="text-muted small mt-1"><?= $activeWorkerCount ?> <?= t('active workers on payroll') ?></div>
        <a href="<?= BASE_URL ?>/modules/expenses/index.php" class="btn btn-sm btn-outline-dark mt-3"><?= t('View Expenses') ?></a>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card-panel">
      <div class="card-panel-header d-flex justify-content-between align-items-center">
        <span><?= t('Recent Sales') ?></span>
        <a href="<?= BASE_URL ?>/modules/sales/index.php" class="small text-decoration-none text-normal fw-normal"><?= t('View All') ?></a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <tbody>
            <?php if (!$recentSales): ?><tr><td class="text-center text-muted py-3"><?= t('No sales recorded yet.') ?></td></tr><?php endif; ?>
            <?php foreach ($recentSales as $s): ?>
              <tr>
                <td class="table-serial"><?= h($s['sale_no']) ?></td>
                <td><?= h($s['customer_name']) ?></td>
                <td class="text-muted"><?= h($s['brand'] . ' ' . $s['model_name']) ?></td>
                <td><span class="badge-status-<?= $s['sale_type'] === 'cash' ? 'paid' : 'pending' ?>"><?= t(ucfirst($s['sale_type'])) ?></span></td>
                <td class="table-serial text-end"><?= money($s['sale_price']) ?></td>
                <td class="table-serial text-muted text-end"><?= h(date('d M', strtotime($s['sale_date']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-panel">
      <div class="card-panel-header d-flex justify-content-between align-items-center">
        <span><?= t('Overdue Installments') ?></span>
        <a href="<?= BASE_URL ?>/modules/installments/index.php" class="small text-decoration-none text-normal fw-normal"><?= t('View All') ?></a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <tbody>
            <?php if (!$overdueInstallments): ?><tr><td class="text-center text-muted py-3"><?= t('No overdue installments.') ?></td></tr><?php endif; ?>
            <?php foreach ($overdueInstallments as $o): ?>
              <tr class="table-danger">
                <td><?= h($o['customer_name']) ?> <span class="table-serial small text-muted">(<?= h($o['serial_no']) ?>)</span></td>
                <td class="table-serial text-end"><?= money($o['monthly_installment_amount']) ?></td>
                <td class="table-serial text-end"><?= (int) $o['days_overdue'] ?>d</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  const trendLabels = <?= json_encode($trendLabels) ?>;
  const trendSales = <?= json_encode($trendSales) ?>;
  const trendProfit = <?= json_encode($trendProfit) ?>;
  const trendExpenses = <?= json_encode($trendExpenses) ?>;

  Chart.defaults.font.family = "-apple-system, 'Segoe UI', Roboto, sans-serif";
  Chart.defaults.color = '#6B7785';

  new Chart(document.getElementById('salesTrendChart'), {
    type: 'line',
    data: {
      labels: trendLabels,
      datasets: [{
        label: 'Sales Revenue',
        data: trendSales,
        borderColor: '#C4501E',
        backgroundColor: 'rgba(196,80,30,0.08)',
        pointBackgroundColor: '#C4501E',
        borderWidth: 2,
        tension: 0.35,
        fill: true,
      }],
    },
    options: {
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, grid: { color: '#EEF0F1' } }, x: { grid: { display: false } } },
    },
  });

  new Chart(document.getElementById('stockPieChart'), {
    type: 'doughnut',
    data: {
      labels: ['<?= t('In Stock') ?>', '<?= t('Sold') ?>'],
      datasets: [{ data: [<?= $inStockCount ?>, <?= $soldCount ?>], backgroundColor: ['#1E7A4C', '#12253E'], borderWidth: 0 }],
    },
    options: { cutout: '68%', plugins: { legend: { position: 'bottom' } } },
  });

  new Chart(document.getElementById('profitExpenseChart'), {
    type: 'bar',
    data: {
      labels: trendLabels,
      datasets: [
        { label: '<?= t('Profit') ?>', data: trendProfit, backgroundColor: '#1E7A4C', borderRadius: 3 },
        { label: '<?= t('Expenses') ?>', data: trendExpenses, backgroundColor: '#B23A32', borderRadius: 3 },
      ],
    },
    options: { scales: { y: { beginAtZero: true, grid: { color: '#EEF0F1' } }, x: { grid: { display: false } } } },
  });
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
