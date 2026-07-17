<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Purchases';
$activeModule = 'purchases';

$supplierId = (int) ($_GET['supplier_id'] ?? 0);
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$conditions = [];
$params = [];
if ($supplierId) { $conditions[] = 'p.supplier_id = ?'; $params[] = $supplierId; }
if ($from !== '') { $conditions[] = 'p.purchase_date >= ?'; $params[] = $from; }
if ($to !== '') { $conditions[] = 'p.purchase_date <= ?'; $params[] = $to; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM purchases p $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT p.*, s.name AS supplier_name, (SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS bike_count
     FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
     $where ORDER BY p.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('When new stock arrives, record it here invoice-wise — the stock register is built automatically.') ?></p>
  <a href="<?= BASE_URL ?>/modules/purchases/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Purchase') ?></a>
</div>

<div class="card-panel">
  <div class="card-panel-header">
    <form method="get" class="row g-2 align-items-center" style="text-transform:none;font-weight:400;">
      <div class="col-md-4">
        <select name="supplier_id" class="form-select form-select-sm">
          <option value=""><?= t('All Suppliers') ?></option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $supplierId === (int) $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <input type="date" name="from" value="<?= h($from) ?>" class="form-control form-control-sm">
      </div>
      <div class="col-md-3">
        <input type="date" name="to" value="<?= h($to) ?>" class="form-control form-control-sm">
      </div>
      <div class="col-md-2">
        <button class="btn btn-outline-dark btn-sm w-100"><?= t('Filter') ?></button>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Invoice No.') ?></th><th><?= t('Supplier') ?></th><th><?= t('Bikes') ?></th><th><?= t('Total') ?></th><th><?= t('Date') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$purchases): ?>
          <tr><td colspan="6" class="text-center text-muted py-4"><?= t('No purchases found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($purchases as $p): ?>
          <tr>
            <td class="table-serial"><?= h($p['invoice_no']) ?></td>
            <td><?= h($p['supplier_name']) ?></td>
            <td class="table-serial"><?= (int) $p['bike_count'] ?></td>
            <td class="table-serial"><?= money($p['total_amount']) ?></td>
            <td class="table-serial"><?= h(date('d M Y', strtotime($p['purchase_date']))) ?></td>
            <td class="text-end"><a href="<?= BASE_URL ?>/modules/purchases/view.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('View') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
