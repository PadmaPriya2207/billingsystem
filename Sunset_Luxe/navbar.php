<?php
// navbar.php — Reusable collapsible sidebar navigation (included via header.php)
if (!isset($activePage)) {
    $activePage = 'dashboard';
}
$navLinks = [
    ['id' => 'dashboard',   'href' => 'dashboard.php',   'icon' => 'fa-chart-pie',            'label' => 'Dashboard'],
    ['id' => 'products',    'href' => 'products.php',    'icon' => 'fa-box-open',             'label' => 'Products'],
    ['id' => 'add_product', 'href' => 'add_product.php', 'icon' => 'fa-square-plus',          'label' => 'Add Product'],
    ['id' => 'billing',     'href' => 'billing.php',     'icon' => 'fa-file-invoice-dollar',  'label' => 'Billing Studio'],
    ['id' => 'bills',       'href' => 'bills.php',       'icon' => 'fa-clock-rotate-left',    'label' => 'Bill History'],
    ['id' => 'low_stock',   'href' => 'low_stock.php',   'icon' => 'fa-triangle-exclamation', 'label' => 'Stock Intelligence', 'count' => 4],
    ['id' => 'settings',    'href' => 'settings.php',    'icon' => 'fa-gear',                 'label' => 'Settings'],
];
?>
<aside class="sidebar no-print" id="slSidebar">
  <div class="sidebar-brand">
    <span class="brand-mark" aria-hidden="true">
      <svg width="20" height="20" viewBox="0 0 40 40" fill="none">
        <path d="M9 26.5H31" stroke="#D7A54A" stroke-width="2.2" stroke-linecap="round"/>
        <path d="M12.5 26.5C12.5 22.36 15.86 19 20 19C24.14 19 27.5 22.36 27.5 26.5" fill="#F26B50"/>
        <path d="M20 10.5V14.5" stroke="#FFB28D" stroke-width="2.2" stroke-linecap="round"/>
      </svg>
    </span>
    <span class="brand-text">SUNSET LUXE</span>
  </div>

  <nav class="sidebar-nav" aria-label="Main navigation">
    <?php foreach ($navLinks as $link): ?>
      <?php $isActive = ($activePage === $link['id']); ?>
      <a href="<?php echo htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8'); ?>" class="nav-link<?php echo $isActive ? ' active' : ''; ?>">
        <span class="nav-link-inner">
          <i class="fa-solid <?php echo htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
          <span><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></span>
        </span>
        <?php if (!empty($link['count'])): ?>
          <span class="nav-count"><?php echo (int)$link['count']; ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-profile">
      <img src="images/admin-avatar.png" alt="Priya Nair" class="avatar-sm">
      <div>
        <div class="admin-name">Priya Nair</div>
        <div class="admin-role">Store Director</div>
      </div>
    </div>
<a href="logout.php" class="nav-link logout-link">
      <span class="nav-link-inner">
        <i class="fa-solid fa-right-from-bracket"></i>
        <span>Logout</span>
      </span>
    </a>
  </div>
</aside>