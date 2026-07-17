<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, s.address AS supplier_address FROM purchases p JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ?');
$stmt->execute([$id]);
$purchase = $stmt->fetch();

if (!$purchase) {
    flash_set('danger', t('Purchase invoice not found.'));
    redirect('/modules/purchases/index.php');
}

$itemsStmt = $pdo->prepare(
    'SELECT pi.*, b.serial_no, b.model_name, b.brand, b.color, b.engine_number, b.chassis_number, b.status
     FROM purchase_items pi JOIN bikes b ON b.id = pi.bike_id
     WHERE pi.purchase_id = ?'
);
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Purchase Invoice — ' . $purchase['invoice_no'];
$activeModule = 'purchases';
include __DIR__ . '/../../includes/header.php';
?>

<a href="<?= BASE_URL ?>/modules/purchases/index.php" class="text-decoration-none small">&larr; <?= t('Purchases list') ?></a>

<div class="card-panel p-4 my-3">
  <div class="d-flex justify-content-between flex-wrap">
    <div>
      <div class="h5 table-serial mb-1"><?= h($purchase['invoice_no']) ?></div>
      <div class="text-muted"><?= h($purchase['supplier_name']) ?><?= $purchase['supplier_phone'] ? ' &middot; ' . h($purchase['supplier_phone']) : '' ?></div>
      <?php if ($purchase['supplier_address']): ?><div class="text-muted small"><?= h($purchase['supplier_address']) ?></div><?php endif; ?>
    </div>
    <div class="text-end">
      <div class="text-muted small"><?= t('Purchase Date') ?></div>
      <div class="table-serial"><?= h(date('d M Y', strtotime($purchase['purchase_date']))) ?></div>
      <div class="text-muted small mt-2"><?= t('Total Amount') ?></div>
      <div class="table-serial fw-semibold fs-5"><?= money($purchase['total_amount']) ?></div>
    </div>
  </div>
  <?php if ($purchase['notes']): ?><p class="mt-3 mb-0 small text-muted"><?= t('Notes') ?>: <?= h($purchase['notes']) ?></p><?php endif; ?>
</div>

<div class="card-panel">
  <div class="card-panel-header"><?= t('Bikes in this Invoice') ?></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Stock No.') ?></th><th><?= t('Brand / Model') ?></th><th><?= t('Color') ?></th><th><?= t('Engine No.') ?></th><th><?= t('Chassis No.') ?></th><th><?= t('Unit Price') ?></th><th><?= t('Status') ?></th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td class="table-serial"><?= h($it['serial_no']) ?></td>
            <td><?= h($it['brand'] . ' ' . $it['model_name']) ?></td>
            <td><?= h($it['color']) ?></td>
            <td class="table-serial"><?= h($it['engine_number']) ?></td>
            <td class="table-serial"><?= h($it['chassis_number']) ?></td>
            <td class="table-serial"><?= money($it['unit_price']) ?></td>
            <td><span class="badge-status-<?= h($it['status']) ?>"><?= t($it['status'] === 'in_stock' ? 'In Stock' : 'Sold') ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
