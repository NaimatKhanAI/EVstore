<?php
$activeModule = $activeModule ?? '';
$navItems = [
    'dashboard'    => ['label' => 'Dashboard',    'icon' => 'bi-speedometer2',   'url' => '/modules/dashboard/index.php'],
    'customers'    => ['label' => 'Customers',    'icon' => 'bi-people',         'url' => '/modules/customers/index.php'],
    'inventory'    => ['label' => 'Inventory',    'icon' => 'bi-bicycle',        'url' => '/modules/inventory/index.php'],
    'purchases'    => ['label' => 'Purchases',    'icon' => 'bi-truck',          'url' => '/modules/purchases/index.php'],
    'sales'        => ['label' => 'Sales',        'icon' => 'bi-cash-coin',      'url' => '/modules/sales/index.php'],
    'installments' => ['label' => 'Installments', 'icon' => 'bi-calendar-check','url' => '/modules/installments/index.php'],
    'workers'      => ['label' => 'Workers',      'icon' => 'bi-person-badge',   'url' => '/modules/workers/index.php'],
    'expenses'     => ['label' => 'Expenses',     'icon' => 'bi-receipt',        'url' => '/modules/expenses/index.php'],
    'reports'      => ['label' => 'Reports',      'icon' => 'bi-bar-chart-line', 'url' => '/modules/reports/index.php'],
];
?>
<nav class="app-sidebar d-flex flex-column">
  <div class="app-brand">
    <div class="app-brand-name"><?= t('EVstore') ?></div>
    <div class="app-brand-sub"><?= t('Showroom Manager') ?></div>
  </div>
  <div class="app-nav flex-grow-1">
    <?php foreach ($navItems as $key => $item): ?>
      <a href="<?= BASE_URL . $item['url'] ?>" class="app-nav-link <?= $activeModule === $key ? 'active' : '' ?>">
        <i class="bi <?= $item['icon'] ?>"></i>
        <span><?= h(t($item['label'])) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</nav>
