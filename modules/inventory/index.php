<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Inventory';
$activeModule = 'inventory';

$search = trim($_GET['q'] ?? '');
$brand = trim($_GET['brand'] ?? '');
$status = trim($_GET['status'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(b.serial_no LIKE ? OR b.engine_number LIKE ? OR b.chassis_number LIKE ? OR b.model_name LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($brand !== '') {
    $conditions[] = 'b.brand = ?';
    $params[] = $brand;
}
if ($status !== '') {
    $conditions[] = 'b.status = ?';
    $params[] = $status;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM bikes b $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT b.*, s.name AS supplier_name FROM bikes b
     JOIN suppliers s ON s.id = b.supplier_id
     $where ORDER BY b.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$bikes = $stmt->fetchAll();

$brands = $pdo->query('SELECT DISTINCT brand FROM bikes ORDER BY brand')->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('Add new stock via a') ?> <a href="<?= BASE_URL ?>/modules/purchases/add.php"><?= t('Purchase invoice') ?></a> <?= t('or directly from here.') ?></p>
  <a href="<?= BASE_URL ?>/modules/inventory/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Stock') ?></a>
</div>

<div class="card-panel">
  <div class="card-panel-header">
    <form method="get" class="row g-2 align-items-center text-normal" style="text-transform:none;font-weight:400;">
      <div class="col-md-4">
        <input type="text" name="q" value="<?= h($search) ?>" class="form-control form-control-sm" placeholder="<?= h(t('Search by serial, engine no., chassis no. or model')) ?>">
      </div>
      <div class="col-md-3">
        <select name="brand" class="form-select form-select-sm">
          <option value=""><?= t('All Brands') ?></option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= h($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= h($b) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select form-select-sm">
          <option value=""><?= t('All Status') ?></option>
          <option value="in_stock" <?= $status === 'in_stock' ? 'selected' : '' ?>><?= t('In Stock') ?></option>
          <option value="sold" <?= $status === 'sold' ? 'selected' : '' ?>><?= t('Sold') ?></option>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-outline-dark btn-sm w-100"><?= t('Filter') ?></button>
      </div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Stock No.') ?></th><th><?= t('Brand / Model') ?></th><th><?= t('Color') ?></th><th><?= t('Engine No.') ?></th><th><?= t('Purchase Price') ?></th><th><?= t('Sale Price') ?></th><th><?= t('Status') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$bikes): ?>
          <tr><td colspan="8" class="text-center text-muted py-4"><?= t('No bikes found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($bikes as $b): ?>
          <tr>
            <td class="table-serial"><?= h($b['serial_no']) ?></td>
            <td><?= h($b['brand'] . ' ' . $b['model_name']) ?></td>
            <td><?= h($b['color']) ?></td>
            <td class="table-serial"><?= h($b['engine_number']) ?></td>
            <td class="table-serial"><?= money($b['purchase_price']) ?></td>
            <td class="table-serial"><?= money($b['sale_price']) ?></td>
            <td><span class="badge-status-<?= h($b['status']) ?>"><?= t($b['status'] === 'in_stock' ? 'In Stock' : 'Sold') ?></span></td>
            <td class="text-end">
              <?php if ($b['status'] === 'in_stock'): ?>
                <a href="<?= BASE_URL ?>/modules/inventory/edit.php?id=<?= (int) $b['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Edit') ?></a>
                <button class="btn btn-sm btn-outline-danger"
                  data-delete-url="/api/delete_bike.php"
                  data-delete-id="<?= (int) $b['id'] ?>"
                  data-delete-label="<?= h($b['serial_no']) ?>"><?= t('Delete') ?></button>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
