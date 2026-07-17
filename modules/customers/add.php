<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$editId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$customer = [
    'full_name' => '', 'phone' => '', 'cnic' => '', 'address' => '',
    'guarantor_name' => '', 'guarantor_phone' => '', 'guarantor_cnic' => '',
];

if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', t('Customer not found.'));
        redirect('/modules/customers/index.php');
    }
    $customer = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $customer['full_name']       = trim($_POST['full_name'] ?? '');
    $customer['phone']           = trim($_POST['phone'] ?? '');
    $customer['cnic']            = trim($_POST['cnic'] ?? '');
    $customer['address']         = trim($_POST['address'] ?? '');
    $customer['guarantor_name']  = trim($_POST['guarantor_name'] ?? '');
    $customer['guarantor_phone'] = trim($_POST['guarantor_phone'] ?? '');
    $customer['guarantor_cnic']  = trim($_POST['guarantor_cnic'] ?? '');

    if ($customer['full_name'] === '') $errors[] = t('Full name is required.');
    if ($customer['phone'] === '') $errors[] = t('Phone number is required.');

    if (!$errors) {
        if ($editId) {
            $stmt = $pdo->prepare('UPDATE customers SET full_name=?, phone=?, cnic=?, address=?, guarantor_name=?, guarantor_phone=?, guarantor_cnic=? WHERE id=?');
            $stmt->execute([
                $customer['full_name'], $customer['phone'], $customer['cnic'], $customer['address'],
                $customer['guarantor_name'], $customer['guarantor_phone'], $customer['guarantor_cnic'], $editId,
            ]);
            flash_set('success', t('Customer updated.'));
            redirect('/modules/customers/view.php?id=' . $editId);
        } else {
            $serial = generate_serial($pdo, 'customers', 'CUST');
            $stmt = $pdo->prepare('INSERT INTO customers (serial_no, full_name, phone, cnic, address, guarantor_name, guarantor_phone, guarantor_cnic) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $serial, $customer['full_name'], $customer['phone'], $customer['cnic'], $customer['address'],
                $customer['guarantor_name'], $customer['guarantor_phone'], $customer['guarantor_cnic'],
            ]);
            flash_set('success', t('Customer saved') . " — " . t('Serial No.') . " $serial");
            redirect('/modules/customers/view.php?id=' . $pdo->lastInsertId());
        }
    }
}

$pageTitle = $editId ? 'Edit Customer' : 'New Customer';
$activeModule = 'customers';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:640px">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= h($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Full Name') ?> <span class="required-star">*</span></label>
        <input type="text" name="full_name" class="form-control" value="<?= h($customer['full_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Phone') ?> <span class="required-star">*</span></label>
        <input type="text" name="phone" class="form-control" value="<?= h($customer['phone']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">CNIC</label>
        <input type="text" name="cnic" class="form-control" value="<?= h($customer['cnic']) ?>" placeholder="42101-1234567-1">
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Address') ?></label>
        <input type="text" name="address" class="form-control" value="<?= h($customer['address']) ?>">
      </div>
    </div>

    <hr class="my-4">
    <p class="text-muted small mb-3"><?= t('Guarantor (for installment sales — optional)') ?></p>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label"><?= t('Guarantor Name') ?></label>
        <input type="text" name="guarantor_name" class="form-control" value="<?= h($customer['guarantor_name']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Guarantor Phone') ?></label>
        <input type="text" name="guarantor_phone" class="form-control" value="<?= h($customer['guarantor_phone']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Guarantor CNIC') ?></label>
        <input type="text" name="guarantor_cnic" class="form-control" value="<?= h($customer['guarantor_cnic']) ?>">
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save') ?></button>
      <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
