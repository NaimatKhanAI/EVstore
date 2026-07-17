<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = $_GET['id'] ?? null;
$serial = trim($_GET['serial'] ?? '');

if ($serial !== '') {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE serial_no = ?');
    $stmt->execute([$serial]);
} elseif ($id) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([(int) $id]);
} else {
    redirect('/modules/customers/index.php');
}

$customer = $stmt->fetch();

$pageTitle = 'Customer Profile';
$activeModule = 'customers';
include __DIR__ . '/../../includes/header.php';

if (!$customer) {
    $lookedUp = $serial !== '' ? $serial : '#' . h((string) $id);
    echo '<div class="card-panel p-4">';
    echo '<p class="mb-3">' . t('No customer found for Serial No.') . ' <strong>' . h($lookedUp) . '</strong></p>';
    echo '<a href="' . BASE_URL . '/modules/customers/index.php" class="btn btn-outline-dark btn-sm">&larr; ' . t('Customer list') . '</a>';
    echo '</div>';
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

$salesStmt = $pdo->prepare(
    'SELECT s.*, b.serial_no AS bike_serial, b.model_name, b.brand, b.color
     FROM sales s JOIN bikes b ON b.id = s.bike_id
     WHERE s.customer_id = ? ORDER BY s.sale_date DESC'
);
$salesStmt->execute([$customer['id']]);
$sales = $salesStmt->fetchAll();

$totalSpent = 0;
$totalDues = 0;
foreach ($sales as &$sale) {
    $totalSpent += (float) $sale['sale_price'];
    $sale['installment'] = null;
    $sale['payments'] = [];

    if ($sale['sale_type'] === 'installment') {
        $instStmt = $pdo->prepare('SELECT * FROM installments WHERE sale_id = ?');
        $instStmt->execute([$sale['id']]);
        $installment = $instStmt->fetch();
        if ($installment) {
            $payStmt = $pdo->prepare('SELECT * FROM installment_payments WHERE installment_id = ? ORDER BY month_number ASC');
            $payStmt->execute([$installment['id']]);
            $payments = $payStmt->fetchAll();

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

            $remaining = (float) $installment['total_amount'] - (float) $installment['advance_amount'] - $paidSum;
            $installment['remaining'] = max(0, $remaining);
            $totalDues += $installment['remaining'];

            $sale['installment'] = $installment;
            $sale['payments'] = $payments;
        }
    }
}
unset($sale);
?>

<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <a href="<?= BASE_URL ?>/modules/customers/index.php" class="text-decoration-none small">&larr; <?= t('Customer list') ?></a>
    <h2 class="h4 mt-1 mb-0"><?= h($customer['full_name']) ?></h2>
    <p class="text-muted mb-0 table-serial"><?= h($customer['serial_no']) ?> &middot; <?= h($customer['phone']) ?><?= $customer['cnic'] ? ' &middot; CNIC ' . h($customer['cnic']) : '' ?></p>
  </div>
  <a href="<?= BASE_URL ?>/modules/customers/add.php?id=<?= (int) $customer['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Edit Profile') ?></a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-label"><?= t('Total Spent (Lifetime)') ?></div>
      <div class="stat-value"><?= money($totalSpent) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card <?= $totalDues > 0 ? 'stat-bad' : 'stat-good' ?>">
      <div class="stat-label"><?= t('Outstanding Dues') ?></div>
      <div class="stat-value"><?= money($totalDues) ?></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-label"><?= t('Total Purchases') ?></div>
      <div class="stat-value"><?= count($sales) ?></div>
    </div>
  </div>
</div>

<?php if ($customer['address'] || $customer['guarantor_name']): ?>
<div class="card-panel p-3 mb-4">
  <div class="row small">
    <?php if ($customer['address']): ?><div class="col-md-6"><span class="text-muted"><?= t('Address') ?>:</span> <?= h($customer['address']) ?></div><?php endif; ?>
    <?php if ($customer['guarantor_name']): ?>
      <div class="col-md-6"><span class="text-muted"><?= t('Guarantor') ?>:</span> <?= h($customer['guarantor_name']) ?> (<?= h($customer['guarantor_phone']) ?>)</div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="card-panel">
  <div class="card-panel-header"><?= t('Purchase History') ?></div>
  <?php if (!$sales): ?>
    <p class="text-muted p-4 mb-0"><?= t('No purchases yet.') ?></p>
  <?php endif; ?>
  <?php foreach ($sales as $sale): ?>
    <div class="p-3 border-bottom">
      <div class="d-flex justify-content-between flex-wrap">
        <div>
          <div class="fw-semibold"><?= h($sale['brand'] . ' ' . $sale['model_name']) ?> &middot; <?= h($sale['color']) ?></div>
          <div class="text-muted small table-serial"><?= h($sale['sale_no']) ?> &middot; <?= h(date('d M Y', strtotime($sale['sale_date']))) ?> &middot; <?= t(ucfirst($sale['sale_type'])) ?></div>
        </div>
        <div class="text-end">
          <div class="fw-semibold table-serial"><?= money($sale['sale_price']) ?></div>
          <div class="text-muted small"><?= t('Profit') ?>: <?= money($sale['profit']) ?></div>
        </div>
      </div>

      <?php if ($sale['installment']): ?>
        <?php $inst = $sale['installment']; ?>
        <div class="small text-muted mt-2">
          <?= t('Advance') ?> <?= money($inst['advance_amount']) ?> &middot; <?= t('Monthly') ?> <?= money($inst['monthly_installment_amount']) ?> &times; <?= (int) $inst['total_months'] ?> &middot;
          <?= t('Remaining') ?> <strong><?= money($inst['remaining']) ?></strong>
        </div>
        <div class="table-responsive mt-2">
          <table class="table table-sm mb-0">
            <thead><tr><th>#</th><th><?= t('Due Date') ?></th><th><?= t('Amount') ?></th><th><?= t('Status') ?></th><th><?= t('Paid Date') ?></th></tr></thead>
            <tbody>
              <?php foreach ($sale['payments'] as $p): ?>
                <tr>
                  <td><?= (int) $p['month_number'] ?></td>
                  <td class="table-serial"><?= h(date('d M Y', strtotime($p['due_date']))) ?></td>
                  <td class="table-serial"><?= money($inst['monthly_installment_amount']) ?></td>
                  <td><span class="badge-status-<?= h($p['status']) ?>"><?= t(ucfirst($p['status'])) ?></span></td>
                  <td class="table-serial"><?= $p['paid_date'] ? h(date('d M Y', strtotime($p['paid_date']))) : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
