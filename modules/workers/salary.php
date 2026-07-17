<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$workerId = (int) ($_GET['id'] ?? $_POST['worker_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM workers WHERE id = ?');
$stmt->execute([$workerId]);
$worker = $stmt->fetch();

if (!$worker) {
    flash_set('danger', t('Worker not found.'));
    redirect('/modules/workers/index.php');
}

$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? $_POST['month'] ?? '') ? ($_GET['month'] ?? $_POST['month']) : date('Y-m');
[$year, $monthNum] = array_map('intval', explode('-', $month));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $existsStmt = $pdo->prepare('SELECT id FROM worker_salary_payments WHERE worker_id = ? AND month = ? AND year = ?');
    $existsStmt->execute([$workerId, $monthNum, $year]);
    if ($existsStmt->fetch()) {
        $errors[] = t('This month\'s salary has already been paid.');
    } else {
        $bonus = is_numeric($_POST['bonus'] ?? '') ? (float) $_POST['bonus'] : 0;

        $attStmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM worker_attendance WHERE worker_id = ? AND YEAR(attendance_date) = ? AND MONTH(attendance_date) = ? GROUP BY status");
        $attStmt->execute([$workerId, $year, $monthNum]);
        $counts = ['present' => 0, 'absent' => 0, 'leave' => 0, 'half_day' => 0];
        foreach ($attStmt->fetchAll() as $row) $counts[$row['status']] = (int) $row['cnt'];

        $excessLeave = max(0, $counts['leave'] - ALLOWED_PAID_LEAVES_PER_MONTH);
        $perDay = (float) $worker['monthly_salary'] / SALARY_DAY_DIVISOR;
        $deductions = ($counts['absent'] + $excessLeave) * $perDay;
        $netPaid = max(0, (float) $worker['monthly_salary'] - $deductions + $bonus);

        $i = $pdo->prepare('INSERT INTO worker_salary_payments (worker_id, month, year, base_salary, deductions, bonus, net_paid, payment_date) VALUES (?,?,?,?,?,?,?, CURDATE())');
        $i->execute([$workerId, $monthNum, $year, $worker['monthly_salary'], $deductions, $bonus, $netPaid]);

        flash_set('success', t('Salary paid') . ' — ' . money($netPaid));
        redirect('/modules/workers/salary.php?id=' . $workerId . '&month=' . $month);
    }
}

$attStmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM worker_attendance WHERE worker_id = ? AND YEAR(attendance_date) = ? AND MONTH(attendance_date) = ? GROUP BY status");
$attStmt->execute([$workerId, $year, $monthNum]);
$counts = ['present' => 0, 'absent' => 0, 'leave' => 0, 'half_day' => 0];
foreach ($attStmt->fetchAll() as $row) $counts[$row['status']] = (int) $row['cnt'];

$excessLeave = max(0, $counts['leave'] - ALLOWED_PAID_LEAVES_PER_MONTH);
$perDay = (float) $worker['monthly_salary'] / SALARY_DAY_DIVISOR;
$projectedDeductions = ($counts['absent'] + $excessLeave) * $perDay;
$projectedNet = max(0, (float) $worker['monthly_salary'] - $projectedDeductions);

$paidStmt = $pdo->prepare('SELECT * FROM worker_salary_payments WHERE worker_id = ? AND month = ? AND year = ?');
$paidStmt->execute([$workerId, $monthNum, $year]);
$alreadyPaid = $paidStmt->fetch();

$historyStmt = $pdo->prepare('SELECT * FROM worker_salary_payments WHERE worker_id = ? ORDER BY year DESC, month DESC');
$historyStmt->execute([$workerId]);
$history = $historyStmt->fetchAll();

$pageTitle = 'Salary — ' . $worker['full_name'];
$activeModule = 'workers';
include __DIR__ . '/../../includes/header.php';
?>

<a href="<?= BASE_URL ?>/modules/workers/index.php" class="text-decoration-none small">&larr; <?= t('Workers list') ?></a>
<h2 class="h5 mt-1"><?= h($worker['full_name']) ?> <span class="text-muted table-serial small"><?= h($worker['serial_no']) ?> &middot; <?= h($worker['designation']) ?></span></h2>

<?php foreach ($errors as $e): ?><div class="alert alert-danger mt-3"><?= h($e) ?></div><?php endforeach; ?>

<div class="card-panel p-3 my-3">
  <form method="get" class="d-flex align-items-center gap-2">
    <input type="hidden" name="id" value="<?= $workerId ?>">
    <label class="form-label mb-0 small text-muted"><?= t('Month') ?>:</label>
    <input type="month" name="month" value="<?= h($month) ?>" class="form-control form-control-sm" style="width:180px" onchange="this.form.submit()">
  </form>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Present') ?></div><div class="stat-value"><?= $counts['present'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card stat-bad"><div class="stat-label"><?= t('Absent') ?></div><div class="stat-value"><?= $counts['absent'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Leave') ?> (<?= ALLOWED_PAID_LEAVES_PER_MONTH ?> <?= t('free') ?>)</div><div class="stat-value"><?= $counts['leave'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Half Day') ?></div><div class="stat-value"><?= $counts['half_day'] ?></div></div></div>
</div>

<div class="card-panel p-4" style="max-width:560px">
  <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= t('Base Salary') ?></span><span class="table-serial"><?= money($worker['monthly_salary']) ?></span></div>
  <div class="d-flex justify-content-between mb-2">
    <span class="text-muted"><?= t('Deductions') ?> (<?= $counts['absent'] ?> <?= t('absent') ?> + <?= $excessLeave ?> <?= t('extra leave') ?> &times; <?= money($perDay) ?>/<?= t('day') ?>)</span>
    <span class="table-serial text-danger">- <?= money($projectedDeductions) ?></span>
  </div>

  <?php if ($alreadyPaid): ?>
    <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= t('Bonus') ?></span><span class="table-serial">+ <?= money($alreadyPaid['bonus']) ?></span></div>
    <hr>
    <div class="d-flex justify-content-between fw-semibold fs-5"><span><?= t('Net Paid') ?></span><span class="table-serial"><?= money($alreadyPaid['net_paid']) ?></span></div>
    <div class="alert alert-success mt-3 mb-0"><?= t('This month\'s salary was paid on') ?> <?= h(date('d M Y', strtotime($alreadyPaid['payment_date']))) ?>.</div>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="worker_id" value="<?= $workerId ?>">
      <input type="hidden" name="month" value="<?= h($month) ?>">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="text-muted" for="bonus-input"><?= t('Bonus (optional)') ?></label>
        <input type="number" step="0.01" id="bonus-input" name="bonus" class="form-control form-control-sm" style="width:140px" value="0">
      </div>
      <hr>
      <div class="d-flex justify-content-between fw-semibold fs-5 mb-3"><span><?= t('Estimated Net') ?></span><span class="table-serial"><?= money($projectedNet) ?></span></div>
      <button type="submit" class="btn text-white w-100" style="background:var(--evs-accent)"><?= t('Pay Salary') ?></button>
    </form>
  <?php endif; ?>
</div>

<div class="card-panel mt-4">
  <div class="card-panel-header"><?= t('Salary Payment History') ?></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead class="table-light"><tr><th><?= t('Month') ?></th><th><?= t('Base') ?></th><th><?= t('Deductions') ?></th><th><?= t('Bonus') ?></th><th><?= t('Net Paid') ?></th><th><?= t('Paid On') ?></th></tr></thead>
      <tbody>
        <?php if (!$history): ?><tr><td colspan="6" class="text-center text-muted py-3"><?= t('No salary has been paid yet.') ?></td></tr><?php endif; ?>
        <?php foreach ($history as $h): ?>
          <tr>
            <td class="table-serial"><?= h(date('F Y', mktime(0, 0, 0, (int) $h['month'], 1, (int) $h['year']))) ?></td>
            <td class="table-serial"><?= money($h['base_salary']) ?></td>
            <td class="table-serial text-danger"><?= money($h['deductions']) ?></td>
            <td class="table-serial text-success"><?= money($h['bonus']) ?></td>
            <td class="table-serial fw-semibold"><?= money($h['net_paid']) ?></td>
            <td class="table-serial"><?= h(date('d M Y', strtotime($h['payment_date']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
