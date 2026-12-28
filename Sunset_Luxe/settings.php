<?php
require_once 'auth.php';
?>
<?php
// settings.php — Full Sunset Luxe Settings (POST validation + htmlspecialchars, No Database)
$pageTitle = 'Settings';
$activePage = 'settings';

$adminErrors = [];
$adminSuccess = false;
$adminData = [
    'name'  => 'Priya Nair',
    'role'  => 'Store Director',
    'email' => 'priya@sunsetluxe.com',
    'phone' => '9876543210',
];

$storeErrors = [];
$storeSuccess = false;
$storeData = [
    'storeName' => 'SUNSET LUXE',
    'gstNumber' => '27AABCS1429B1Z5',
    'address'   => '14 Kala Ghoda Heritage Lane, Fort, Mumbai 400001',
    'currency'  => 'INR',
    'taxRate'   => '18',
    'minStock'  => '8',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'admin') {
        $adminData['name']  = trim($_POST['admin_name'] ?? '');
        $adminData['role']  = trim($_POST['admin_role'] ?? '');
        $adminData['email'] = trim($_POST['admin_email'] ?? '');
        $adminData['phone'] = trim($_POST['admin_phone'] ?? '');
        $digits = preg_replace('/\D+/', '', $adminData['phone']);

        if ($adminData['name'] === '' || strlen($adminData['name']) < 2) {
            $adminErrors[] = 'Full name is required (at least 2 characters).';
        }
        if ($adminData['role'] === '') {
            $adminErrors[] = 'Role title cannot be empty.';
        }
        if ($adminData['email'] === '' || !filter_var($adminData['email'], FILTER_VALIDATE_EMAIL)) {
            $adminErrors[] = 'Please enter a valid email address.';
        }
        if ($adminData['phone'] === '' || strlen($digits) < 10 || strlen($digits) > 13) {
            $adminErrors[] = 'Please enter a valid 10 to 13 digit phone number.';
        }
        if (empty($adminErrors)) {
            $adminSuccess = true;
        }
    } elseif ($formType === 'store') {
        $storeData['storeName'] = trim($_POST['store_name'] ?? '');
        $storeData['gstNumber'] = trim($_POST['gst_number'] ?? '');
        $storeData['address']   = trim($_POST['store_address'] ?? '');
        $storeData['currency']  = $_POST['currency'] ?? 'INR';
        $storeData['taxRate']   = trim($_POST['default_tax'] ?? '18');
        $storeData['minStock']  = trim($_POST['default_min_stock'] ?? '8');

        $allowedCur = ['INR', 'USD'];
        if ($storeData['storeName'] === '') {
            $storeErrors[] = 'Store name cannot be empty.';
        }
        if ($storeData['gstNumber'] === '') {
            $storeErrors[] = 'GSTIN number is required.';
        }
        if ($storeData['address'] === '') {
            $storeErrors[] = 'Store address cannot be empty.';
        }
        if (!in_array($storeData['currency'], $allowedCur, true)) {
            $storeErrors[] = 'Please choose a valid currency.';
        }
        if (!is_numeric($storeData['taxRate']) || (float)$storeData['taxRate'] < 0 || (float)$storeData['taxRate'] > 28) {
            $storeErrors[] = 'Default GST must be a number between 0 and 28.';
        }
        if (!ctype_digit($storeData['minStock']) || (int)$storeData['minStock'] < 1) {
            $storeErrors[] = 'Default low-stock threshold must be a whole number of at least 1.';
        }
        if (empty($storeErrors)) {
            $storeSuccess = true;
        }
    }
}

include __DIR__ . '/header.php';
?>
<div style="max-width:860px;">
  <form method="POST" action="settings.php" class="card mb-6" novalidate>
    <input type="hidden" name="form_type" value="admin">
    <div style="display:flex;align-items:center;gap:14px;padding-bottom:16px;margin-bottom:18px;border-bottom:1px solid #F0EAE1;">
      <img src="images/admin-avatar.png" alt="<?php echo htmlspecialchars($adminData['name'], ENT_QUOTES, 'UTF-8'); ?>" class="avatar-lg">
      <div>
        <h2 style="margin:0;font-size:18px;">Administrator Profile</h2>
        <p class="card-sub">Shown in navigation, greeting, and invoices.</p>
      </div>
    </div>

    <?php if (!empty($adminErrors)): ?>
      <div class="alert alert-error" role="alert">
        <strong>Please fix these profile details:</strong>
        <ul style="margin:6px 0 0;padding-left:18px;">
          <?php foreach ($adminErrors as $err): ?>
            <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($adminSuccess): ?>
      <div class="alert alert-success" role="status">
        <strong>Profile validated &amp; submitted (POST — no database):</strong>
        <div style="margin-top:6px;font-size:13px;">
          Name: <strong><?php echo htmlspecialchars($adminData['name'], ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
          Role: <strong><?php echo htmlspecialchars($adminData['role'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
          Email: <strong><?php echo htmlspecialchars($adminData['email'], ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
          Phone: <strong class="tabular"><?php echo htmlspecialchars($adminData['phone'], ENT_QUOTES, 'UTF-8'); ?></strong>
        </div>
      </div>
    <?php endif; ?>

    <div class="grid grid-2">
      <div class="form-group">
        <label for="admin_name">Full Name</label>
        <input id="admin_name" name="admin_name" class="field-input" value="<?php echo htmlspecialchars($adminData['name'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group">
        <label for="admin_role">Role Title</label>
        <input id="admin_role" name="admin_role" class="field-input" value="<?php echo htmlspecialchars($adminData['role'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group">
        <label for="admin_email">Email</label>
        <input id="admin_email" name="admin_email" type="email" class="field-input" value="<?php echo htmlspecialchars($adminData['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group">
        <label for="admin_phone">Phone (10–13 digits)</label>
        <input id="admin_phone" name="admin_phone" class="field-input tabular" value="<?php echo htmlspecialchars($adminData['phone'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;">
      <button type="submit" class="btn btn-primary">Save Profile</button>
    </div>
  </form>

  <form method="POST" action="settings.php" class="card mb-6" novalidate>
    <input type="hidden" name="form_type" value="store">
    <h2 style="margin:0 0 16px;font-size:18px;">Store &amp; Invoice Settings</h2>

    <?php if (!empty($storeErrors)): ?>
      <div class="alert alert-error" role="alert">
        <strong>Please fix these store details:</strong>
        <ul style="margin:6px 0 0;padding-left:18px;">
          <?php foreach ($storeErrors as $err): ?>
            <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($storeSuccess): ?>
      <div class="alert alert-success" role="status">
        <strong>Store settings validated &amp; submitted (POST — no database):</strong>
        <div style="margin-top:6px;font-size:13px;">
          Store: <strong><?php echo htmlspecialchars($storeData['storeName'], ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
          GSTIN: <strong class="mono"><?php echo htmlspecialchars($storeData['gstNumber'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
          Address: <strong><?php echo htmlspecialchars($storeData['address'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
          Currency: <strong><?php echo htmlspecialchars($storeData['currency'], ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
          GST: <strong><?php echo htmlspecialchars($storeData['taxRate'], ENT_QUOTES, 'UTF-8'); ?>%</strong> &middot;
          Low-Stock Threshold: <strong><?php echo htmlspecialchars($storeData['minStock'], ENT_QUOTES, 'UTF-8'); ?> units</strong>
        </div>
      </div>
    <?php endif; ?>

    <div class="grid grid-2">
      <div class="form-group">
        <label for="store_name">Store Name</label>
        <input id="store_name" name="store_name" class="field-input" value="<?php echo htmlspecialchars($storeData['storeName'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group">
        <label for="gst_number">GSTIN</label>
        <input id="gst_number" name="gst_number" class="field-input mono" value="<?php echo htmlspecialchars($storeData['gstNumber'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group" style="grid-column:1 / -1;">
        <label for="store_address">Store Address</label>
        <input id="store_address" name="store_address" class="field-input" value="<?php echo htmlspecialchars($storeData['address'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
      <div class="form-group">
        <label for="currency">Currency</label>
        <select id="currency" name="currency" class="field-select">
          <option value="INR" <?php echo $storeData['currency'] === 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
          <option value="USD" <?php echo $storeData['currency'] === 'USD' ? 'selected' : ''; ?>>USD ($)</option>
        </select>
      </div>
      <div class="form-group">
        <label for="default_tax">Default GST (%)</label>
        <select id="default_tax" name="default_tax" class="field-select">
          <?php foreach (['0', '5', '12', '18'] as $rate): ?>
            <option value="<?php echo $rate; ?>" <?php echo $storeData['taxRate'] === $rate ? 'selected' : ''; ?>><?php echo $rate; ?>%</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="default_min_stock">Low-Stock Threshold (units)</label>
        <input id="default_min_stock" name="default_min_stock" type="number" min="1" class="field-input tabular" value="<?php echo htmlspecialchars($storeData['minStock'], ENT_QUOTES, 'UTF-8'); ?>" required>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;">
      <button type="submit" class="btn btn-dark">Save Store Details</button>
    </div>
  </form>

  <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
    <div>
      <h3 style="margin:0;font-size:16px;">Reset Sample Data</h3>
      <p class="card-sub">Restore initial boutique products and invoices in this browser.</p>
    </div>
    <button type="button" id="resetBtn" class="btn btn-secondary">Restore Defaults</button>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('resetBtn').onclick = function () {
      SL.resetAll();
      SL.toast('Sample data restored', 'Reloading defaults...');
      setTimeout(function () { window.location.reload(); }, 600);
    };
  });
</script>
<?php include __DIR__ . '/footer.php'; ?>