<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Installments';
$activeModule = 'installments';

$statusFilter = trim($_GET['status'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$conditions = [];
$params = [];
if ($statusFilter !== '') { $conditions[] = 'i.status = ?'; $params[] = $statusFilter; }
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM installments i $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT i.*, s.sale_no, c.full_name AS customer_name, c.serial_no AS customer_serial, b.brand, b.model_name
     FROM installments i
     JOIN sales s ON s.id = i.sale_id
     JOIN customers c ON c.id = s.customer_id
     JOIN bikes b ON b.id = s.bike_id
     $where ORDER BY i.id DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$plans = $stmt->fetchAll();

foreach ($plans as &$plan) {
    $pStmt = $pdo->prepare('SELECT * FROM installment_payments WHERE installment_id = ? ORDER BY month_number');
    $pStmt->execute([$plan['id']]);
    $payments = $pStmt->fetchAll();

    $paidSum = 0;
    $paidCount = 0;
    $overdue = false;
    foreach ($payments as $p) {
        if ($p['status'] === 'paid') {
            $paidSum += (float) $p['amount_paid'];
            $paidCount++;
        } elseif (strtotime($p['due_date']) < strtotime('today')) {
            $overdue = true;
        }
    }
    $plan['paid_count'] = $paidCount;
    $plan['total_count'] = count($payments);
    $plan['remaining'] = max(0, (float) $plan['total_amount'] - (float) $plan['advance_amount'] - $paidSum);
    $plan['overdue'] = $overdue && $plan['status'] === 'active';
}
unset($plan);

include __DIR__ . '/../../includes/header.php';
?>

<p class="text-muted mb-3"><?= t('Advance, monthly schedule, and remaining balance — the full record for every plan. Overdue payments are highlighted in red.') ?></p>

<div class="card-panel">
  <div class="card-panel-header">
    <form method="get" class="row g-2" style="text-transform:none;font-weight:400;">
      <div class="col-md-3">
        <select name="status" class="form-select form-select-sm">
          <option value=""><?= t('All Status') ?></option>
          <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= t('Active') ?></option>
          <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>><?= t('Completed') ?></option>
          <option value="defaulted" <?= $statusFilter === 'defaulted' ? 'selected' : '' ?>><?= t('Defaulted') ?></option>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-outline-dark btn-sm w-100"><?= t('Filter') ?></button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Customer') ?></th><th><?= t('Bike') ?></th><th><?= t('Paid') ?></th><th><?= t('Remaining') ?></th><th><?= t('Status') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$plans): ?>
          <tr><td colspan="6" class="text-center text-muted py-4"><?= t('No installment plans found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($plans as $p): ?>
          <tr class="<?= $p['overdue'] ? 'table-danger' : '' ?>">
            <td><?= h($p['customer_name']) ?> <span class="table-serial text-muted small">(<?= h($p['customer_serial']) ?>)</span></td>
            <td><?= h($p['brand'] . ' ' . $p['model_name']) ?></td>
            <td class="table-serial"><?= (int) $p['paid_count'] ?> / <?= (int) $p['total_count'] ?></td>
            <td class="table-serial fw-semibold"><?= money($p['remaining']) ?></td>
            <td>
              <?php if ($p['status'] === 'completed'): ?>
                <span class="badge-status-completed"><?= t('Completed') ?></span>
              <?php elseif ($p['overdue']): ?>
                <span class="badge-status-overdue"><?= t('Overdue') ?></span>
              <?php elseif ($p['status'] === 'defaulted'): ?>
                <span class="badge-status-defaulted"><?= t('Defaulted') ?></span>
              <?php else: ?>
                <span class="badge-status-active"><?= t('On Track') ?></span>
              <?php endif; ?>
            </td>
            <td class="text-end"><a href="<?= BASE_URL ?>/modules/installments/view.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Open') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
