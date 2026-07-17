<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT i.*, s.sale_no, c.id AS customer_id, c.full_name AS customer_name, c.serial_no AS customer_serial, c.phone AS customer_phone,
            b.brand, b.model_name, b.color, b.serial_no AS bike_serial
     FROM installments i
     JOIN sales s ON s.id = i.sale_id
     JOIN customers c ON c.id = s.customer_id
     JOIN bikes b ON b.id = s.bike_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    flash_set('danger', t('Installment plan not found.'));
    redirect('/modules/installments/index.php');
}

$pStmt = $pdo->prepare('SELECT * FROM installment_payments WHERE installment_id = ? ORDER BY month_number');
$pStmt->execute([$id]);
$payments = $pStmt->fetchAll();

$paidSum = 0;
foreach ($payments as &$p) {
    if ($p['status'] !== 'paid' && strtotime($p['due_date']) < strtotime('today')) {
        $p['status'] = 'overdue';
    }
    if ($p['status'] === 'paid') {
        $paidSum += (float) $p['amount_paid'];
    }
}
unset($p);

$remaining = max(0, (float) $plan['total_amount'] - (float) $plan['advance_amount'] - $paidSum);
$nextDue = null;
foreach ($payments as $p) {
    if ($p['status'] !== 'paid') { $nextDue = $p; break; }
}

$pageTitle = 'Installment Plan — ' . $plan['customer_name'];
$activeModule = 'installments';
include __DIR__ . '/../../includes/header.php';
?>

<a href="<?= BASE_URL ?>/modules/installments/index.php" class="text-decoration-none small">&larr; <?= t('Installments list') ?></a>

<div class="card-panel p-4 my-3">
  <div class="d-flex justify-content-between flex-wrap">
    <div>
      <div class="h5 mb-1"><a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= (int) $plan['customer_id'] ?>"><?= h($plan['customer_name']) ?></a></div>
      <div class="text-muted table-serial"><?= h($plan['customer_serial']) ?> &middot; <?= h($plan['customer_phone']) ?></div>
      <div class="mt-2"><?= h($plan['brand'] . ' ' . $plan['model_name']) ?> &middot; <?= h($plan['color']) ?> &middot; <span class="table-serial"><?= h($plan['bike_serial']) ?></span></div>
    </div>
    <div>
      <?php if ($plan['status'] === 'completed'): ?>
        <span class="badge-status-completed"><?= t('Completed') ?></span>
      <?php else: ?>
        <span class="badge-status-active"><?= t('Active') ?></span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Total Price') ?></div><div class="stat-value"><?= money($plan['total_amount']) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Advance Paid') ?></div><div class="stat-value"><?= money($plan['advance_amount']) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-label"><?= t('Monthly') ?></div><div class="stat-value"><?= money($plan['monthly_installment_amount']) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card stat-bad"><div class="stat-label"><?= t('Remaining Balance') ?></div><div class="stat-value"><?= money($remaining) ?></div></div></div>
</div>

<?php if ($nextDue): ?>
<div class="card-panel p-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <div>
    <div class="fw-semibold"><?= t('Next Due') ?> — <?= t('Month') ?> <?= (int) $nextDue['month_number'] ?></div>
    <div class="text-muted small"><?= t('Due') ?> <?= h(date('d M Y', strtotime($nextDue['due_date']))) ?> &middot; <?= money($plan['monthly_installment_amount']) ?></div>
  </div>
  <button class="btn text-white" style="background:var(--evs-accent)" id="mark-paid-btn"
    data-payment-id="<?= (int) $nextDue['id'] ?>"
    data-amount-due="<?= h($plan['monthly_installment_amount']) ?>">
    <?= t('Mark as Paid') ?>
  </button>
</div>
<?php endif; ?>

<div class="card-panel">
  <div class="card-panel-header"><?= t('Full Payment Schedule') ?></div>
  <div class="table-responsive">
    <table class="table table-sm mb-0">
      <thead class="table-light"><tr><th>#</th><th><?= t('Due Date') ?></th><th><?= t('Amount') ?></th><th><?= t('Paid') ?></th><th><?= t('Status') ?></th><th><?= t('Paid Date') ?></th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr class="<?= $p['status'] === 'overdue' ? 'table-danger' : '' ?>">
            <td><?= (int) $p['month_number'] ?></td>
            <td class="table-serial"><?= h(date('d M Y', strtotime($p['due_date']))) ?></td>
            <td class="table-serial"><?= money($plan['monthly_installment_amount']) ?></td>
            <td class="table-serial"><?= money($p['amount_paid']) ?></td>
            <td><span class="badge-status-<?= h($p['status']) ?>"><?= t(ucfirst($p['status'])) ?></span></td>
            <td class="table-serial"><?= $p['paid_date'] ? h(date('d M Y', strtotime($p['paid_date']))) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$extraScripts = ['/assets/js/installments.js'];
include __DIR__ . '/../../includes/footer.php';
?>
