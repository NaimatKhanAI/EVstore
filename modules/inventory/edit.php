<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM bikes WHERE id = ?');
$stmt->execute([$id]);
$bike = $stmt->fetch();

if (!$bike) {
    flash_set('danger', t('Bike not found.'));
    redirect('/modules/inventory/index.php');
}
if ($bike['status'] !== 'in_stock') {
    flash_set('danger', t('A sold bike cannot be edited.'));
    redirect('/modules/inventory/index.php');
}

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model_name'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $engine = trim($_POST['engine_number'] ?? '');
    $chassis = trim($_POST['chassis_number'] ?? '');
    $salePrice = trim($_POST['sale_price'] ?? '');
    $supplierId = (int) ($_POST['supplier_id'] ?? 0);

    if ($brand === '') $errors[] = t('Brand is required.');
    if ($model === '') $errors[] = t('Model is required.');
    if ($color === '') $errors[] = t('Color is required.');
    if ($engine === '') $errors[] = t('Engine number is required.');
    if ($chassis === '') $errors[] = t('Chassis number is required.');
    if (!is_numeric($salePrice) || $salePrice <= 0) $errors[] = t('Enter a valid sale price.');
    if (!$supplierId) $errors[] = t('Select a supplier.');

    if (!$errors) {
        $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM bikes WHERE (engine_number = ? OR chassis_number = ?) AND id != ?');
        $dupStmt->execute([$engine, $chassis, $id]);
        if ($dupStmt->fetchColumn() > 0) {
            $errors[] = t('This engine or chassis number is registered on another bike.');
        }
    }

    if (!$errors) {
        $u = $pdo->prepare('UPDATE bikes SET brand=?, model_name=?, color=?, engine_number=?, chassis_number=?, sale_price=?, supplier_id=? WHERE id=?');
        $u->execute([$brand, $model, $color, $engine, $chassis, $salePrice, $supplierId, $id]);
        flash_set('success', t('Stock updated.'));
        redirect('/modules/inventory/index.php');
    }
    $bike = array_merge($bike, compact('brand', 'model', 'color', 'engine', 'chassis', 'salePrice', 'supplierId'));
}

$pageTitle = 'Edit Stock — ' . $bike['serial_no'];
$activeModule = 'inventory';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:760px">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Supplier') ?> <span class="required-star">*</span></label>
        <select name="supplier_id" class="form-select" required>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= (int) $bike['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Stock No.') ?></label>
        <input type="text" class="form-control" value="<?= h($bike['serial_no']) ?>" disabled>
      </div>

      <div class="col-md-4">
        <label class="form-label"><?= t('Brand') ?> <span class="required-star">*</span></label>
        <input type="text" name="brand" class="form-control" value="<?= h($bike['brand']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Model') ?> <span class="required-star">*</span></label>
        <input type="text" name="model_name" class="form-control" value="<?= h($bike['model_name']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Color') ?> <span class="required-star">*</span></label>
        <input type="text" name="color" class="form-control" value="<?= h($bike['color']) ?>" required>
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Engine Number') ?> <span class="required-star">*</span></label>
        <input type="text" name="engine_number" class="form-control" value="<?= h($bike['engine_number']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Chassis Number') ?> <span class="required-star">*</span></label>
        <input type="text" name="chassis_number" class="form-control" value="<?= h($bike['chassis_number']) ?>" required>
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Purchase Price (Rs.)') ?></label>
        <input type="text" class="form-control" value="<?= money($bike['purchase_price']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Sale Price (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="sale_price" class="form-control" value="<?= h($bike['sale_price']) ?>" required>
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Update') ?></button>
      <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
