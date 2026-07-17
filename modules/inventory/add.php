<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();

$form = [
    'supplier_id' => '', 'new_supplier_name' => '',
    'brand' => '', 'model_name' => '', 'color' => '',
    'engine_number' => '', 'chassis_number' => '',
    'purchase_price' => '', 'sale_price' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    if ($form['supplier_id'] === '' && $form['new_supplier_name'] === '') $errors[] = t('Select a supplier or enter a new supplier name.');
    if ($form['brand'] === '') $errors[] = t('Brand is required.');
    if ($form['model_name'] === '') $errors[] = t('Model is required.');
    if ($form['color'] === '') $errors[] = t('Color is required.');
    if ($form['engine_number'] === '') $errors[] = t('Engine number is required.');
    if ($form['chassis_number'] === '') $errors[] = t('Chassis number is required.');
    if (!is_numeric($form['purchase_price']) || $form['purchase_price'] <= 0) $errors[] = t('Enter a valid purchase price.');
    if (!is_numeric($form['sale_price']) || $form['sale_price'] <= 0) $errors[] = t('Enter a valid sale price.');

    if (!$errors) {
        $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM bikes WHERE engine_number = ? OR chassis_number = ?');
        $dupStmt->execute([$form['engine_number'], $form['chassis_number']]);
        if ($dupStmt->fetchColumn() > 0) {
            $errors[] = t('This engine or chassis number is already registered.');
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $supplierId = $form['supplier_id'] !== '' ? (int) $form['supplier_id'] : null;
            if (!$supplierId) {
                $s = $pdo->prepare('INSERT INTO suppliers (name) VALUES (?)');
                $s->execute([$form['new_supplier_name']]);
                $supplierId = (int) $pdo->lastInsertId();
            }

            $bikeSerial = generate_serial($pdo, 'bikes', 'BIKE');
            $b = $pdo->prepare(
                'INSERT INTO bikes (serial_no, model_name, brand, color, engine_number, chassis_number, purchase_price, sale_price, supplier_id, status, purchase_date)
                 VALUES (?,?,?,?,?,?,?,?,?, "in_stock", CURDATE())'
            );
            $b->execute([
                $bikeSerial, $form['model_name'], $form['brand'], $form['color'],
                $form['engine_number'], $form['chassis_number'], $form['purchase_price'], $form['sale_price'], $supplierId,
            ]);
            $bikeId = (int) $pdo->lastInsertId();

            $invoiceNo = generate_serial($pdo, 'purchases', 'PUR');
            $p = $pdo->prepare('INSERT INTO purchases (invoice_no, supplier_id, purchase_date, total_amount, notes) VALUES (?,?,CURDATE(),?,?)');
            $p->execute([$invoiceNo, $supplierId, $form['purchase_price'], 'Added directly via Inventory']);
            $purchaseId = (int) $pdo->lastInsertId();

            $pi = $pdo->prepare('INSERT INTO purchase_items (purchase_id, bike_id, quantity, unit_price) VALUES (?,?,1,?)');
            $pi->execute([$purchaseId, $bikeId, $form['purchase_price']]);

            $pdo->commit();
            flash_set('success', t('Stock added') . ' — ' . t('Serial No.') . " $bikeSerial");
            redirect('/modules/inventory/index.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = t('Could not save') . ': ' . $e->getMessage();
        }
    }
}

$pageTitle = 'New Stock';
$activeModule = 'inventory';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:760px">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Supplier') ?></label>
        <select name="supplier_id" class="form-select">
          <option value="">— <?= t('Select') ?> —</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $form['supplier_id'] == $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Or New Supplier Name') ?></label>
        <input type="text" name="new_supplier_name" class="form-control" value="<?= h($form['new_supplier_name']) ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label"><?= t('Brand') ?> <span class="required-star">*</span></label>
        <input type="text" name="brand" class="form-control" value="<?= h($form['brand']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Model') ?> <span class="required-star">*</span></label>
        <input type="text" name="model_name" class="form-control" value="<?= h($form['model_name']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Color') ?> <span class="required-star">*</span></label>
        <input type="text" name="color" class="form-control" value="<?= h($form['color']) ?>" required>
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Engine Number') ?> <span class="required-star">*</span></label>
        <input type="text" name="engine_number" class="form-control" value="<?= h($form['engine_number']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Chassis Number') ?> <span class="required-star">*</span></label>
        <input type="text" name="chassis_number" class="form-control" value="<?= h($form['chassis_number']) ?>" required>
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Purchase Price (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="purchase_price" class="form-control" value="<?= h($form['purchase_price']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Suggested Sale Price (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="sale_price" class="form-control" value="<?= h($form['sale_price']) ?>" required>
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save') ?></button>
      <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
