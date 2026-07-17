<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
$errors = [];

$supplierId = '';
$newSupplierName = '';
$purchaseDate = date('Y-m-d');
$rows = [['brand' => '', 'model_name' => '', 'color' => '', 'engine_number' => '', 'chassis_number' => '', 'purchase_price' => '', 'sale_price' => '']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $supplierId = trim($_POST['supplier_id'] ?? '');
    $newSupplierName = trim($_POST['new_supplier_name'] ?? '');
    $purchaseDate = trim($_POST['purchase_date'] ?? date('Y-m-d'));

    $brands = $_POST['brand'] ?? [];
    $models = $_POST['model_name'] ?? [];
    $colors = $_POST['color'] ?? [];
    $engines = $_POST['engine_number'] ?? [];
    $chassis = $_POST['chassis_number'] ?? [];
    $purchasePrices = $_POST['purchase_price'] ?? [];
    $salePrices = $_POST['sale_price'] ?? [];

    $rows = [];
    for ($i = 0; $i < count($brands); $i++) {
        $rows[] = [
            'brand' => trim($brands[$i] ?? ''),
            'model_name' => trim($models[$i] ?? ''),
            'color' => trim($colors[$i] ?? ''),
            'engine_number' => trim($engines[$i] ?? ''),
            'chassis_number' => trim($chassis[$i] ?? ''),
            'purchase_price' => trim($purchasePrices[$i] ?? ''),
            'sale_price' => trim($salePrices[$i] ?? ''),
        ];
    }

    if ($supplierId === '' && $newSupplierName === '') $errors[] = t('Select a supplier or enter a new supplier name.');
    if (!$rows) $errors[] = t('Add at least one bike.');

    $seenEngines = [];
    foreach ($rows as $i => $r) {
        $n = $i + 1;
        $rowLabel = t('Row') . " $n: ";
        if ($r['brand'] === '') $errors[] = $rowLabel . t('Brand is required.');
        if ($r['model_name'] === '') $errors[] = $rowLabel . t('Model is required.');
        if ($r['color'] === '') $errors[] = $rowLabel . t('Color is required.');
        if ($r['engine_number'] === '') $errors[] = $rowLabel . t('Engine number is required.');
        if ($r['chassis_number'] === '') $errors[] = $rowLabel . t('Chassis number is required.');
        if (!is_numeric($r['purchase_price']) || $r['purchase_price'] <= 0) $errors[] = $rowLabel . t('Enter a valid purchase price.');
        if (!is_numeric($r['sale_price']) || $r['sale_price'] <= 0) $errors[] = $rowLabel . t('Enter a valid sale price.');
        if ($r['engine_number'] !== '' && in_array($r['engine_number'], $seenEngines, true)) $errors[] = $rowLabel . t('This engine number is duplicated in this invoice.');
        $seenEngines[] = $r['engine_number'];
    }

    if (!$errors) {
        $dupStmt = $pdo->prepare('SELECT COUNT(*) FROM bikes WHERE engine_number = ? OR chassis_number = ?');
        foreach ($rows as $i => $r) {
            $dupStmt->execute([$r['engine_number'], $r['chassis_number']]);
            if ($dupStmt->fetchColumn() > 0) {
                $errors[] = t('Row') . ' ' . ($i + 1) . ': ' . t('This engine or chassis number is already registered.');
            }
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $finalSupplierId = $supplierId !== '' ? (int) $supplierId : null;
            if (!$finalSupplierId) {
                $s = $pdo->prepare('INSERT INTO suppliers (name) VALUES (?)');
                $s->execute([$newSupplierName]);
                $finalSupplierId = (int) $pdo->lastInsertId();
            }

            $totalAmount = array_sum(array_column($rows, 'purchase_price'));
            $invoiceNo = generate_serial($pdo, 'purchases', 'PUR');
            $p = $pdo->prepare('INSERT INTO purchases (invoice_no, supplier_id, purchase_date, total_amount, notes) VALUES (?,?,?,?,?)');
            $p->execute([$invoiceNo, $finalSupplierId, $purchaseDate, $totalAmount, trim($_POST['notes'] ?? '')]);
            $purchaseId = (int) $pdo->lastInsertId();

            $bikeStmt = $pdo->prepare(
                'INSERT INTO bikes (serial_no, model_name, brand, color, engine_number, chassis_number, purchase_price, sale_price, supplier_id, status, purchase_date)
                 VALUES (?,?,?,?,?,?,?,?,?, "in_stock", ?)'
            );
            $itemStmt = $pdo->prepare('INSERT INTO purchase_items (purchase_id, bike_id, quantity, unit_price) VALUES (?,?,1,?)');

            foreach ($rows as $r) {
                $bikeSerial = generate_serial($pdo, 'bikes', 'BIKE');
                $bikeStmt->execute([
                    $bikeSerial, $r['model_name'], $r['brand'], $r['color'],
                    $r['engine_number'], $r['chassis_number'], $r['purchase_price'], $r['sale_price'],
                    $finalSupplierId, $purchaseDate,
                ]);
                $itemStmt->execute([$purchaseId, (int) $pdo->lastInsertId(), $r['purchase_price']]);
            }

            $pdo->commit();
            flash_set('success', t('Purchase saved') . ' — ' . t('Invoice') . " $invoiceNo");
            redirect('/modules/purchases/view.php?id=' . $purchaseId);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = t('Could not save') . ': ' . $e->getMessage();
        }
    }
}

$pageTitle = 'New Purchase';
$activeModule = 'purchases';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post" id="purchase-form">
    <?= csrf_field() ?>
    <div class="row g-3 mb-2">
      <div class="col-md-4">
        <label class="form-label"><?= t('Supplier') ?></label>
        <select name="supplier_id" class="form-select">
          <option value="">— <?= t('Select') ?> —</option>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $supplierId == $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Or New Supplier Name') ?></label>
        <input type="text" name="new_supplier_name" class="form-control" value="<?= h($newSupplierName) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label"><?= t('Purchase Date') ?></label>
        <input type="date" name="purchase_date" class="form-control" value="<?= h($purchaseDate) ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label"><?= t('Notes') ?></label>
        <input type="text" name="notes" class="form-control">
      </div>
    </div>

    <hr class="my-3">
    <p class="fw-semibold mb-2"><?= t('Bikes in this Invoice') ?></p>

    <div id="bike-rows">
      <?php foreach ($rows as $r): ?>
        <div class="row g-2 bike-row border-top pt-2 pb-2 align-items-center">
          <div class="col"><input required name="brand[]" placeholder="<?= h(t('Brand')) ?>" class="form-control form-control-sm" value="<?= h($r['brand']) ?>"></div>
          <div class="col"><input required name="model_name[]" placeholder="<?= h(t('Model')) ?>" class="form-control form-control-sm" value="<?= h($r['model_name']) ?>"></div>
          <div class="col"><input required name="color[]" placeholder="<?= h(t('Color')) ?>" class="form-control form-control-sm" value="<?= h($r['color']) ?>"></div>
          <div class="col"><input required name="engine_number[]" placeholder="<?= h(t('Engine No.')) ?>" class="form-control form-control-sm" value="<?= h($r['engine_number']) ?>"></div>
          <div class="col"><input required name="chassis_number[]" placeholder="<?= h(t('Chassis No.')) ?>" class="form-control form-control-sm" value="<?= h($r['chassis_number']) ?>"></div>
          <div class="col"><input required type="number" step="0.01" name="purchase_price[]" placeholder="<?= h(t('Purchase Rs.')) ?>" class="form-control form-control-sm" value="<?= h($r['purchase_price']) ?>"></div>
          <div class="col"><input required type="number" step="0.01" name="sale_price[]" placeholder="<?= h(t('Sale Rs.')) ?>" class="form-control form-control-sm" value="<?= h($r['sale_price']) ?>"></div>
          <div class="col-auto"><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></div>
        </div>
      <?php endforeach; ?>
    </div>

    <template id="bike-row-template">
      <div class="row g-2 bike-row border-top pt-2 pb-2 align-items-center">
        <div class="col"><input required name="brand[]" placeholder="<?= h(t('Brand')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required name="model_name[]" placeholder="<?= h(t('Model')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required name="color[]" placeholder="<?= h(t('Color')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required name="engine_number[]" placeholder="<?= h(t('Engine No.')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required name="chassis_number[]" placeholder="<?= h(t('Chassis No.')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required type="number" step="0.01" name="purchase_price[]" placeholder="<?= h(t('Purchase Rs.')) ?>" class="form-control form-control-sm"></div>
        <div class="col"><input required type="number" step="0.01" name="sale_price[]" placeholder="<?= h(t('Sale Rs.')) ?>" class="form-control form-control-sm"></div>
        <div class="col-auto"><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></div>
      </div>
    </template>

    <div class="mt-3">
      <button type="button" id="add-row-btn" class="btn btn-sm btn-outline-dark">+ <?= t('One more bike') ?></button>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save Purchase') ?></button>
      <a href="<?= BASE_URL ?>/modules/purchases/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php
$extraScripts = ['/assets/js/purchases.js'];
include __DIR__ . '/../../includes/footer.php';
?>
