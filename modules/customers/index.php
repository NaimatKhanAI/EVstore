<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$pageTitle = 'Customers';
$activeModule = 'customers';

$search = trim($_GET['q'] ?? '');
[$page, $perPage, $offset] = paginate_params(15);

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE full_name LIKE ? OR phone LIKE ? OR serial_no LIKE ? OR cnic LIKE ?';
    $like = "%$search%";
    $params = [$like, $like, $like, $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM customers $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$customers = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0"><?= t('Every customer has their own Serial No. — look them up below to see their full record.') ?></p>
  <a href="<?= BASE_URL ?>/modules/customers/add.php" class="btn btn-sm text-white" style="background:var(--evs-accent)">+ <?= t('New Customer') ?></a>
</div>

<div class="card-panel mb-3 p-3">
  <form class="row g-2" method="get" action="<?= BASE_URL ?>/modules/customers/view.php">
    <div class="col-auto flex-grow-1">
      <input type="text" name="serial" class="form-control" placeholder="<?= h(t('Enter Serial No. (e.g. CUST-0001) to view the full record')) ?>">
    </div>
    <div class="col-auto">
      <button class="btn btn-outline-dark"><?= t('View') ?></button>
    </div>
  </form>
</div>

<div class="card-panel">
  <div class="card-panel-header d-flex justify-content-between align-items-center">
    <span><?= t('All Customers') ?></span>
    <form method="get" class="d-flex">
      <input type="text" name="q" value="<?= h($search) ?>" class="form-control form-control-sm" placeholder="<?= h(t('Search by name, phone, CNIC or serial')) ?>" style="width:260px">
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= t('Serial No.') ?></th><th><?= t('Name') ?></th><th><?= t('Phone') ?></th><th>CNIC</th><th><?= t('Joined') ?></th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$customers): ?>
          <tr><td colspan="6" class="text-center text-muted py-4"><?= t('No customers found.') ?></td></tr>
        <?php endif; ?>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td class="table-serial"><a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= (int)$c['id'] ?>"><?= h($c['serial_no']) ?></a></td>
            <td><?= h($c['full_name']) ?></td>
            <td class="table-serial"><?= h($c['phone']) ?></td>
            <td class="table-serial"><?= h($c['cnic']) ?></td>
            <td><?= h(date('d M Y', strtotime($c['created_at']))) ?></td>
            <td class="text-end">
              <a href="<?= BASE_URL ?>/modules/customers/add.php?id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= t('Edit') ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3"><?= pagination_links($page, $total, $perPage) ?></div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
