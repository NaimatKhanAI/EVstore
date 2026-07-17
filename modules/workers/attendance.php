<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$workerId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM workers WHERE id = ?');
$stmt->execute([$workerId]);
$worker = $stmt->fetch();

if (!$worker) {
    flash_set('danger', t('Worker not found.'));
    redirect('/modules/workers/index.php');
}

$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
$monthStart = $month . '-01';
$daysInMonth = (int) date('t', strtotime($monthStart));
$firstDayOfWeek = (int) date('N', strtotime($monthStart)); // 1 (Mon) .. 7 (Sun)

$attStmt = $pdo->prepare('SELECT attendance_date, status FROM worker_attendance WHERE worker_id = ? AND attendance_date BETWEEN ? AND ?');
$attStmt->execute([$workerId, $monthStart, date('Y-m-t', strtotime($monthStart))]);
$attendanceByDay = [];
foreach ($attStmt->fetchAll() as $row) {
    $attendanceByDay[(int) date('j', strtotime($row['attendance_date']))] = $row['status'];
}

$summary = ['present' => 0, 'absent' => 0, 'leave' => 0, 'half_day' => 0];
foreach ($attendanceByDay as $status) {
    if (isset($summary[$status])) $summary[$status]++;
}

$prevMonth = date('Y-m', strtotime($monthStart . ' -1 month'));
$nextMonth = date('Y-m', strtotime($monthStart . ' +1 month'));

$pageTitle = 'Attendance — ' . $worker['full_name'];
$activeModule = 'workers';
include __DIR__ . '/../../includes/header.php';

$statusLabels = ['present' => t('Present'), 'absent' => t('Absent'), 'leave' => t('Leave'), 'half_day' => t('Half Day')];
$weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
?>

<a href="<?= BASE_URL ?>/modules/workers/index.php" class="text-decoration-none small">&larr; <?= t('Workers list') ?></a>
<h2 class="h5 mt-1"><?= h($worker['full_name']) ?> <span class="text-muted table-serial small"><?= h($worker['serial_no']) ?></span></h2>

<div class="row g-3 my-2">
  <div class="col-6 col-md-3"><div class="stat-card stat-good"><div class="stat-label"><?= t('Present') ?></div><div class="stat-value"><?= $summary['present'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card stat-bad"><div class="stat-label"><?= t('Absent') ?></div><div class="stat-value"><?= $summary['absent'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Leave') ?></div><div class="stat-value"><?= $summary['leave'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Half Day') ?></div><div class="stat-value"><?= $summary['half_day'] ?></div></div></div>
</div>

<div class="card-panel p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <a href="?id=<?= $workerId ?>&month=<?= $prevMonth ?>" class="btn btn-sm btn-outline-secondary">&larr; <?= t('Previous Month') ?></a>
    <div class="fw-semibold"><?= h(date('F Y', strtotime($monthStart))) ?></div>
    <a href="?id=<?= $workerId ?>&month=<?= $nextMonth ?>" class="btn btn-sm btn-outline-secondary"><?= t('Next Month') ?> &rarr;</a>
  </div>

  <div class="calendar-grid">
    <?php foreach ($weekdays as $d): ?>
      <div class="calendar-head"><?= t($d) ?></div>
    <?php endforeach; ?>

    <?php for ($i = 1; $i < $firstDayOfWeek; $i++): ?>
      <div class="calendar-cell calendar-cell-empty"></div>
    <?php endfor; ?>

    <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
      <?php
      $status = $attendanceByDay[$day] ?? null;
      $dateStr = $month . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
      $cellClass = $status ? 'calendar-status-' . $status : '';
      ?>
      <button type="button" class="calendar-cell attendance-cell <?= $cellClass ?>" data-worker-id="<?= $workerId ?>" data-date="<?= $dateStr ?>" data-status="<?= h($status ?? '') ?>">
        <span class="calendar-day-num"><?= $day ?></span>
        <span class="calendar-day-status"><?= $status ? h($statusLabels[$status] ?? $status) : '' ?></span>
      </button>
    <?php endfor; ?>
  </div>
  <p class="text-muted small mt-3 mb-0"><?= t('Click any day to mark or update attendance.') ?></p>
</div>

<?php
$extraScripts = ['/assets/js/workers.js'];
include __DIR__ . '/../../includes/footer.php';
?>
