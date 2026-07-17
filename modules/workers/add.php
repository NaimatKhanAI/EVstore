<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$editId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$worker = ['full_name' => '', 'phone' => '', 'cnic' => '', 'designation' => '', 'monthly_salary' => '', 'joining_date' => date('Y-m-d'), 'status' => 'active'];

if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM workers WHERE id = ?');
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', t('Worker not found.'));
        redirect('/modules/workers/index.php');
    }
    $worker = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $worker['full_name'] = trim($_POST['full_name'] ?? '');
    $worker['phone'] = trim($_POST['phone'] ?? '');
    $worker['cnic'] = trim($_POST['cnic'] ?? '');
    $worker['designation'] = trim($_POST['designation'] ?? '');
    $worker['monthly_salary'] = trim($_POST['monthly_salary'] ?? '');
    $worker['joining_date'] = trim($_POST['joining_date'] ?? date('Y-m-d'));
    $worker['status'] = trim($_POST['status'] ?? 'active');

    if ($worker['full_name'] === '') $errors[] = t('Full name is required.');
    if ($worker['phone'] === '') $errors[] = t('Phone is required.');
    if ($worker['designation'] === '') $errors[] = t('Designation is required.');
    if (!is_numeric($worker['monthly_salary']) || $worker['monthly_salary'] <= 0) $errors[] = t('Enter a valid monthly salary.');

    if (!$errors) {
        if ($editId) {
            $u = $pdo->prepare('UPDATE workers SET full_name=?, phone=?, cnic=?, designation=?, monthly_salary=?, joining_date=?, status=? WHERE id=?');
            $u->execute([$worker['full_name'], $worker['phone'], $worker['cnic'], $worker['designation'], $worker['monthly_salary'], $worker['joining_date'], $worker['status'], $editId]);
            flash_set('success', t('Worker updated.'));
        } else {
            $serial = generate_serial($pdo, 'workers', 'EMP');
            $i = $pdo->prepare('INSERT INTO workers (serial_no, full_name, phone, cnic, designation, monthly_salary, joining_date, status) VALUES (?,?,?,?,?,?,?,?)');
            $i->execute([$serial, $worker['full_name'], $worker['phone'], $worker['cnic'], $worker['designation'], $worker['monthly_salary'], $worker['joining_date'], $worker['status']]);
            flash_set('success', t('Worker saved') . ' — ' . t('Serial No.') . " $serial");
        }
        redirect('/modules/workers/index.php');
    }
}

$pageTitle = $editId ? 'Edit Worker' : 'New Worker';
$activeModule = 'workers';
include __DIR__ . '/../../includes/header.php';
?>

<div class="card-panel p-4" style="max-width:640px">
  <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label"><?= t('Full Name') ?> <span class="required-star">*</span></label>
        <input type="text" name="full_name" class="form-control" value="<?= h($worker['full_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Phone') ?> <span class="required-star">*</span></label>
        <input type="text" name="phone" class="form-control" value="<?= h($worker['phone']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">CNIC</label>
        <input type="text" name="cnic" class="form-control" value="<?= h($worker['cnic']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label"><?= t('Designation') ?> <span class="required-star">*</span></label>
        <input type="text" name="designation" class="form-control" value="<?= h($worker['designation']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Monthly Salary (Rs.)') ?> <span class="required-star">*</span></label>
        <input type="number" step="0.01" name="monthly_salary" class="form-control" value="<?= h($worker['monthly_salary']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Joining Date') ?></label>
        <input type="date" name="joining_date" class="form-control" value="<?= h($worker['joining_date']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label"><?= t('Status') ?></label>
        <select name="status" class="form-select">
          <option value="active" <?= $worker['status'] === 'active' ? 'selected' : '' ?>><?= t('Active') ?></option>
          <option value="inactive" <?= $worker['status'] === 'inactive' ? 'selected' : '' ?>><?= t('Inactive') ?></option>
        </select>
      </div>
    </div>

    <div class="mt-4">
      <button type="submit" class="btn text-white" style="background:var(--evs-accent)"><?= t('Save') ?></button>
      <a href="<?= BASE_URL ?>/modules/workers/index.php" class="btn btn-link"><?= t('Cancel') ?></a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
