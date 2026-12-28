<?php
// header.php — Reusable Sunset Luxe HTML head, layout shell & top bar (No Database)
if (!isset($pageTitle)) {
    $pageTitle = 'Business Overview';
}
if (!isset($activePage)) {
    $activePage = 'dashboard';
}
if (!isset($useCharts)) {
    $useCharts = false;
}
$storeName = 'SUNSET LUXE';
$adminName = 'Priya Nair';
$adminRole = 'Store Director';
$todayLabel = date('D, d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="css/style.css">
  <?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <?php endif; ?>
</head>
<body>
  <div class="sidebar-overlay" id="slOverlay"></div>
  <div class="app-shell">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="main-col">
      <header class="topbar no-print" id="slTopbar">
        <div class="topbar-left">
          <button type="button" class="icon-btn mobile-toggle" id="mobMenuBtn" aria-label="Open menu">
            <i class="fa-solid fa-bars"></i>
          </button>
          <h1 class="page-title"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
        </div>
        <div class="search-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" id="globalSearchInput" class="search-input" placeholder="Search products, invoices, customers..." aria-label="Global search">
        </div>
        <div class="topbar-right">
          <span class="topbar-date"><?php echo htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8'); ?></span>
          <a href="low_stock.php" class="icon-btn" title="Stock Alerts">
            <i class="fa-regular fa-bell"></i>
            <span class="notif-badge">4</span>
          </a>
          <a href="settings.php" class="profile-chip">
            <img src="images/admin-avatar.png" alt="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>" class="avatar-sm">
            <div class="profile-meta">
              <div class="admin-name"><?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="admin-role"><?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </a>
        </div>
       <a href="/Sunset_Luxe_LiveServer/logout.php" class="profile-chip">Logout</a>
      </header>
      <main class="content">