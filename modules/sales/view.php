<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT s.*, c.full_name AS customer_name, c.serial_no AS customer_serial, c.phone AS customer_phone,
            b.serial_no AS bike_serial, b.brand, b.model_name, b.color, b.engine_number, b.chassis_number, b.purchase_price
     FROM sales s
     JOIN customers c ON c.id = s.customer_id
     JOIN bikes b ON b.id = s.bike_id
     WHERE s.id = ?'
);
$stmt->execute([$id]);
$sale = $stmt->fetch();

if (!$sale) {
    flash_set('danger', t('Sale not found.'));
    redirect('/modules/sales/index.php');
}

$installment = null;
$payments = [];
if ($sale['sale_type'] === 'installment') {
    $iStmt = $pdo->prepare('SELECT * FROM installments WHERE sale_id = ?');
    $iStmt->execute([$id]);
    $installment = $iStmt->fetch();
    if ($installment) {
        $pStmt = $pdo->prepare('SELECT * FROM installment_payments WHERE installment_id = ? ORDER BY month_number');
        $pStmt->execute([$installment['id']]);
        $payments = $pStmt->fetchAll();
        foreach ($payments as &$p) {
            if ($p['status'] !== 'paid' && strtotime($p['due_date']) < strtotime('today')) {
                $p['status'] = 'overdue';
            }
        }
        unset($p);
    }
}

$pageTitle = 'Sale — ' . $sale['sale_no'];
$activeModule = 'sales';
include __DIR__ . '/../../includes/header.php';
?>

<a href="<?= BASE_URL ?>/modules/sales/index.php" class="text-decoration-none small">&larr; <?= t('Sales list') ?></a>

<div class="card-panel p-4 my-3">
  <div class="d-flex justify-content-between flex-wrap">
    <div>
      <div class="h5 table-serial mb-1"><?= h($sale['sale_no']) ?></div>
      <div><?= h($sale['brand'] . ' ' . $sale['model_name']) ?> &middot; <?= h($sale['color']) ?> &middot; <span class="table-serial"><?= h($sale['bike_serial']) ?></span></div>
      <div class="text-muted small table-serial"><?= t('Engine') ?> <?= h($sale['engine_number']) ?> &middot; <?= t('Chassis') ?> <?= h($sale['chassis_number']) ?></div>
      <div class="mt-2"><?= t('Customer') ?>: <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= (int) $sale['customer_id'] ?>"><?= h($sale['customer_name']) ?></a> <span class="table-serial text-muted">(<?= h($sale['customer_serial']) ?>)</span></div>
    </div>
    <div class="text-end">
      <div class="text-muted small"><?= t('Sale Date') ?></div>
      <div class="table-serial"><?= h(date('d M Y', strtotime($sale['sale_date']))) ?></div>
      <div class="text-muted small mt-2"><?= t('Sale Price') ?></div>
      <div class="table-serial fw-semibold fs-5"><?= money($sale['sale_price']) ?></div>
      <div class="text-muted small mt-2"><?= t('Profit') ?></div>
      <div class="table-serial fw-semibold <?= $sale['profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($sale['profit']) ?></div>
    </div>
  </div>
</div>

<?php if ($installment): ?>
  <?php
  $paidSum = 0;
  foreach ($payments as $p) if ($p['status'] === 'paid') $paidSum += (float) $p['amount_paid'];
  $remaining = max(0, (float) $installment['total_amount'] - (float) $installment['advance_amount'] - $paidSum);
  ?>
  <div class="card-panel mb-3 p-3">
    <div class="row text-center">
      <div class="col-md-3"><div class="text-muted small"><?= t('Advance Paid') ?></div><div class="table-serial fw-semibold"><?= money($installment['advance_amount']) ?></div></div>
      <div class="col-md-3"><div class="text-muted small"><?= t('Monthly') ?></div><div class="table-serial fw-semibold"><?= money($installment['monthly_installment_amount']) ?></div></div>
      <div class="col-md-3"><div class="text-muted small"><?= t('Months') ?></div><div class="table-serial fw-semibold"><?= (int) $installment['total_months'] ?></div></div>
      <div class="col-md-3"><div class="text-muted small"><?= t('Remaining') ?></div><div class="table-serial fw-semibold text-danger"><?= money($remaining) ?></div></div>
    </div>
  </div>

  <div class="card-panel">
    <div class="card-panel-header d-flex justify-content-between align-items-center">
      <span><?= t('Installment Schedule') ?></span>
      <a href="<?= BASE_URL ?>/modules/installments/view.php?id=<?= (int) $installment['id'] ?>" class="btn btn-sm text-white" style="background:var(--evs-accent); text-transform:none; font-weight:600;"><?= t('Record Payment') ?></a>
    </div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead class="table-light"><tr><th>#</th><th><?= t('Due Date') ?></th><th><?= t('Amount') ?></th><th><?= t('Status') ?></th><th><?= t('Paid Date') ?></th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><?= (int) $p['month_number'] ?></td>
              <td class="table-serial"><?= h(date('d M Y', strtotime($p['due_date']))) ?></td>
              <td class="table-serial"><?= money($installment['monthly_installment_amount']) ?></td>
              <td><span class="badge-status-<?= h($p['status']) ?>"><?= t(ucfirst($p['status'])) ?></span></td>
              <td class="table-serial"><?= $p['paid_date'] ? h(date('d M Y', strtotime($p['paid_date']))) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
