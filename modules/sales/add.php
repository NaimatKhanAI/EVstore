<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$customers = $pdo->query('SELECT * FROM customers ORDER BY full_name')->fetchAll();
$availableBikes = $pdo->query("SELECT * FROM bikes WHERE status = 'in_stock' ORDER BY brand, model_name")->fetchAll();

$errors = [];
$form = [
    'customer_id' => '', 'new_customer_name' => '', 'new_customer_phone' => '',
    'bike_id' => '', 'sale_type' => 'cash', 'sale_date' => date('Y-m-d'),
    'sale_price' => '', 'advance_amount' => '', 'monthly_installment_amount' => '', 'total_months' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    if ($form['customer_id'] === '' && $form['new_customer_name'] === '') $errors[] = t('Select a customer or enter a new customer name.');
    if ($form['new_customer_name'] !== '' && $form['new_customer_phone'] === '') $errors[] = t('Phone number is required for a new customer.');
    if ($form['bike_id'] === '') $errors[] = t('Select a bike.');
    if (!is_numeric($form['sale_price']) || $form['sale_price'] <= 0) $errors[] = t('Enter a valid sale price.');

    $bike = null;
    if ($form['bike_id'] !== '') {
        $bStmt = $pdo->prepare("SELECT * FROM bikes WHERE id = ? AND status = 'in_stock'");
        $bStmt->execute([(int) $form['bike_id']]);
        $bike = $bStmt->fetch();
        if (!$bike) $errors[] = t('This bike is no longer in stock — select another one.');
    }

    if ($form['sale_type'] === 'installment') {
        if (!is_numeric($form['advance_amount']) || $form['advance_amount'] < 0) $errors[] = t('Enter a valid advance amount.');
        if (!is_numeric($form['monthly_installment_amount']) || $form['monthly_installment_amount'] <= 0) $errors[] = t('Enter a valid monthly installment amount.');
        if (!ctype_digit($form['total_months']) || (int) $form['total_months'] <= 0) $errors[] = t('Enter a valid number of months.');
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $customerId = $form['customer_id'] !== '' ? (int) $form['customer_id'] : null;
            if (!$customerId) {
                $serial = generate_serial($pdo, 'customers', 'CUST');
                $c = $pdo->prepare('INSERT INTO customers (serial_no, full_name, phone) VALUES (?,?,?)');
                $c->execute([$serial, $form['new_customer_name'], $form['new_customer_phone']]);
                $customerId = (int) $pdo->lastInsertId();
            }

            $profit = (float) $form['sale_price'] - (float) $bike['purchase_price'];
            $saleNo = generate_serial($pdo, 'sales', 'SALE');
            $s = $pdo->prepare('INSERT INTO sales (sale_no, bike_id, customer_id, sale_type, sale_price, profit, sale_date) VALUES (?,?,?,?,?,?,?)');
            $s->execute([$saleNo, $bike['id'], $customerId, $form['sale_type'], $form['sale_price'], $profit, $form['sale_date']]);
            $saleId = (int) $pdo->lastInsertId();

            $pdo->prepare("UPDATE bikes SET status = 'sold' WHERE id = ?")->execute([$bike['id']]);

            if ($form['sale_type'] === 'installment') {
                $months = (int) $form['total_months'];
                $i = $pdo->prepare('INSERT INTO installments (sale_id, total_amount, advance_amount, monthly_installment_amount, total_months, start_date, status) VALUES (?,?,?,?,?,?, "active")');
                $i->execute([$saleId, $form['sale_price'], $form['advance_amount'], $form['monthly_installment_amount'], $months, $form['sale_date']]);
                $installmentId = (int) $pdo->lastInsertId();

                $payStmt = $pdo->prepare('INSERT INTO installment_payments (installment_id, month_number, amount_paid, due_date, status) VALUES (?,?,0,?,"pending")');
                for ($m = 1; $m <= $months; $m++) {
                    $dueDate = date('Y-m-d', strtotime($form['sale_date'] . " +$m month"));
                    $payStmt->execute([$installmentId, $m, $dueDate]);
                }
            }

            $pdo->commit();
            flash_set('success', t('Sale saved') . " — $saleNo");
            redirect('/modules/sales/view.php?id=' . $saleId);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = t('Could not save') . ': ' . $e->getMessage();
        }
    }
}

$pageTitle = 'New Sale';
$activeModule = 'sales';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:760px">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post" id="sale-form">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Customer') ?></label>
        <select name="customer_id" class="form-select">
          <option value="">— <?= t('Select') ?> —</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $form['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= h($c['serial_no'] . ' — ' . $c['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label"><?= t('Or New Customer Name') ?></label>
        <input type="text" name="new_customer_name" class="form-control" value="<?= h($form['new_customer_name']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label"><?= t('Phone') ?></label>
        <input type="text" name="new_customer_phone" class="form-control" value="<?= h($form['new_customer_phone']) ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Bike (In Stock)') ?> <span class="required-star">*</span></label>
        <select name="bike_id" class="form-select" required id="bike-select">
          <option value="">— <?= t('Select') ?> —</option>
          <?php foreach ($availableBikes as $b): ?>
            <option value="<?= (int) $b['id'] ?>" data-suggested="<?= h($b['sale_price']) ?>" <?= $form['bike_id'] == $b['id'] ? 'selected' : '' ?>>
              <?= h($b['serial_no'] . ' — ' . $b['brand'] . ' ' . $b['model_name'] . ' (' . $b['color'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label"><?= t('Sale Date') ?></label>
        <input type="date" name="sale_date" class="form-control" value="<?= h($form['sale_date']) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label"><?= t('Sale Type') ?></label>
        <select name="sale_type" class="form-select" id="sale-type">
          <option value="cash" <?= $form['sale_type'] === 'cash' ? 'selected' : '' ?>><?= t('Cash') ?></option>
          <option value="installment" <?= $form['sale_type'] === 'installment' ? 'selected' : '' ?>><?= t('Installment') ?></option>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label"><?= t('Sale Price (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="sale_price" id="sale-price" class="form-control" value="<?= h($form['sale_price']) ?>" required>
        <div class="form-text"><?= t('For installment sales, this is the total bike price (advance + all installments).') ?></div>
      </div>
    </div>

    <div id="installment-fields" class="row g-3 mt-1 border-top pt-3" style="display:none;">
      <div class="col-md-4">
        <label class="form-label"><?= t('Advance Amount (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="advance_amount" class="form-control" value="<?= h($form['advance_amount']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Monthly Installment (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="monthly_installment_amount" class="form-control" value="<?= h($form['monthly_installment_amount']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Number of Months') ?> <span class="required-star">*</span></label>
        <input type="number" name="total_months" class="form-control" value="<?= h($form['total_months']) ?>">
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save Sale') ?></button>
      <a href="<?= BASE_URL ?>/modules/sales/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<script>
  const saleTypeSelect = document.getElementById('sale-type');
  const installmentFields = document.getElementById('installment-fields');
  const bikeSelect = document.getElementById('bike-select');
  const salePriceInput = document.getElementById('sale-price');

  function toggleInstallmentFields() {
    const isInstallment = saleTypeSelect.value === 'installment';
    installmentFields.style.display = isInstallment ? 'flex' : 'none';
    installmentFields.querySelectorAll('input').forEach((el) => (el.required = isInstallment));
  }
  saleTypeSelect.addEventListener('change', toggleInstallmentFields);
  toggleInstallmentFields();

  bikeSelect.addEventListener('change', function () {
    const opt = bikeSelect.options[bikeSelect.selectedIndex];
    const suggested = opt ? opt.getAttribute('data-suggested') : '';
    if (suggested && !salePriceInput.value) {
      salePriceInput.value = suggested;
    }
  });
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
