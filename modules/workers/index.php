<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Workers';
$activeModule = 'workers';

$workers = $pdo->query('SELECT * FROM workers ORDER BY joining_date DESC')->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('Click a worker\'s name to mark attendance or process salary.') ?></p>
  <a href="<?= BASE_URL ?>/modules/workers/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Worker') ?></a>
</div>

<div class="card-panel">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Code') ?></th><th><?= t('Name') ?></th><th><?= t('Designation') ?></th><th><?= t('Phone') ?></th><th><?= t('Monthly Salary') ?></th><th><?= t('Status') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$workers): ?>
          <tr><td colspan="7" class="text-center text-muted py-4"><?= t('No workers found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($workers as $w): ?>
          <tr>
            <td class="table-serial"><?= h($w['serial_no']) ?></td>
            <td><?= h($w['full_name']) ?></td>
            <td><?= h($w['designation']) ?></td>
            <td class="table-serial"><?= h($w['phone']) ?></td>
            <td class="table-serial"><?= money($w['monthly_salary']) ?></td>
            <td><span class="badge-status-<?= h($w['status']) ?>"><?= t($w['status'] === 'active' ? 'Active' : 'Inactive') ?></span></td>
            <td class="text-end">
              <a href="<?= BASE_URL ?>/modules/workers/attendance.php?id=<?= (int) $w['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Attendance') ?></a>
              <a href="<?= BASE_URL ?>/modules/workers/salary.php?id=<?= (int) $w['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Salary') ?></a>
              <a href="<?= BASE_URL ?>/modules/workers/add.php?id=<?= (int) $w['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Edit') ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
