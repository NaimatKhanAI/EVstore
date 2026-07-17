<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Sales';
$activeModule = 'sales';

$saleType = trim($_GET['sale_type'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$conditions = [];
$params = [];
if ($saleType !== '') { $conditions[] = 's.sale_type = ?'; $params[] = $saleType; }
if ($from !== '') { $conditions[] = 's.sale_date >= ?'; $params[] = $from; }
if ($to !== '') { $conditions[] = 's.sale_date <= ?'; $params[] = $to; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sales s $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT s.*, c.full_name AS customer_name, c.serial_no AS customer_serial, b.brand, b.model_name, b.serial_no AS bike_serial
     FROM sales s
     JOIN customers c ON c.id = s.customer_id
     JOIN bikes b ON b.id = s.bike_id
     $where ORDER BY s.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$sales = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('The moment a sale is recorded, stock flips to "Sold" and profit is calculated automatically.') ?></p>
  <a href="<?= BASE_URL ?>/modules/sales/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Sale') ?></a>
</div>

<div class="card-panel">
  <div class="card-panel-header">
    <form method="get" class="row g-2 align-items-center" style="text-transform:none;font-weight:400;">
      <div class="col-md-3">
        <select name="sale_type" class="form-select form-select-sm">
          <option value=""><?= t('All Types') ?></option>
          <option value="cash" <?= $saleType === 'cash' ? 'selected' : '' ?>><?= t('Cash') ?></option>
          <option value="installment" <?= $saleType === 'installment' ? 'selected' : '' ?>><?= t('Installment') ?></option>
        </select>
      </div>
      <div class="col-md-3"><input type="date" name="from" value="<?= h($from) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><input type="date" name="to" value="<?= h($to) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-2"><button class="btn btn-outline-dark btn-sm w-100"><?= t('Filter') ?></button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Sale No.') ?></th><th><?= t('Customer') ?></th><th><?= t('Bike') ?></th><th><?= t('Type') ?></th><th><?= t('Sale Price') ?></th><th><?= t('Profit') ?></th><th><?= t('Date') ?></th></tr>
      </thead>
      <tbody>
        <?php if (!$sales): ?>
          <tr><td colspan="7" class="text-center text-muted py-4"><?= t('No sales found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($sales as $s): ?>
          <tr>
            <td class="table-serial"><a href="<?= BASE_URL ?>/modules/sales/view.php?id=<?= (int) $s['id'] ?>"><?= h($s['sale_no']) ?></a></td>
            <td><a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= (int) $s['customer_id'] ?>"><?= h($s['customer_name']) ?></a> <span class="text-muted table-serial small">(<?= h($s['customer_serial']) ?>)</span></td>
            <td><?= h($s['brand'] . ' ' . $s['model_name']) ?></td>
            <td><?= t(ucfirst($s['sale_type'])) ?></td>
            <td class="table-serial"><?= money($s['sale_price']) ?></td>
            <td class="table-serial <?= $s['profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($s['profit']) ?></td>
            <td class="table-serial"><?= h(date('d M Y', strtotime($s['sale_date']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
