<?php
require_once 'auth.php';
?>
<?php
$pageTitle  = 'Business Overview';
$activePage = 'dashboard';
$useCharts  = true;
include __DIR__ . '/header.php';
?>
<section style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:24px;">
  <div style="display:flex;align-items:center;gap:16px;">
    <img src="images/admin-avatar.png" alt="Priya Nair" class="avatar-lg">
    <div>
      <h2 id="dashGreeting" style="margin:0;font-size:26px;">Welcome back, Priya</h2>
      <p id="dashSub" style="margin:4px 0 0;color:#665D58;font-size:14px;"><?php echo htmlspecialchars(date('l, d F Y'), ENT_QUOTES, 'UTF-8'); ?> &middot; Business performance overview</p>
    </div>
  </div>
  <div style="display:flex;gap:10px;">
    <a href="add_product.php" class="btn btn-secondary"><i class="fa-solid fa-plus"></i> Add Product</a>
    <a href="billing.php" class="btn btn-primary"><i class="fa-solid fa-file-invoice-dollar"></i> New Bill</a>
  </div>
</section>

<section class="grid grid-4 mb-6" id="kpiGrid"></section>

<section class="grid split-8-4 mb-6">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;">
      <div>
        <h3 class="card-title">Revenue Analytics</h3>
        <p class="card-sub" id="chartSub">Revenue performance overview</p>
      </div>
      <div class="segmented" id="rangeTabs">
        <button type="button" class="seg-btn" data-range="day">Day</button>
        <button type="button" class="seg-btn active" data-range="week">Week</button>
        <button type="button" class="seg-btn" data-range="month">Month</button>
      </div>
    </div>
    <div style="height:260px;"><canvas id="revChart"></canvas></div>
  </div>

  <div class="card">
    <h3 class="card-title">Inventory Overview</h3>
    <p class="card-sub" style="margin-bottom:18px;">Available units by category</p>
    <div style="height:260px;"><canvas id="catChart"></canvas></div>
  </div>
</section>

<section class="grid split-8-4 mb-6">
  <div class="card card-flush">
    <div class="card-head">
      <div>
        <h3 class="card-title">Recent Billing Activity</h3>
        <p class="card-sub">Click any row to view and print its invoice</p>
      </div>
      <a href="bills.php" class="btn-link">View all &rarr;</a>
    </div>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Bill ID</th><th>Customer</th><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
        <tbody id="recentBillsBody"></tbody>
      </table>
    </div>
  </div>

  <div class="card card-flush">
    <div class="card-head">
      <div>
        <h3 class="card-title">Stock Warnings</h3>
        <p class="card-sub">Items below minimum threshold</p>
      </div>
      <a href="low_stock.php" class="btn-link">Manage</a>
    </div>
    <div id="warnList" style="padding:8px 24px 16px;"></div>
  </div>
</section>

<section>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <div>
      <h3 class="card-title">Best-Selling Products</h3>
      <p class="card-sub">Top performers by cumulative units sold</p>
    </div>
    <a href="products.php" class="btn-link">Browse catalogue &rarr;</a>
  </div>
  <div class="grid grid-4" id="bestSellers"></div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
<script>
var products = [];
var bills = [];

Promise.all([
  fetch('get_products.php').then(response => response.json()),
  fetch('get_bills.php').then(response => response.json())
]).then(function (data) {
  products = data[0];
bills = data[1];
products = products.map(function (p) {
  return {
    ...p,
    availableQuantity: p.quantity,
   minStockLevel: p.minStockLevel,
    soldCount: 0
  };
});

bills = bills.map(function (b) {
  return {
    ...b,
    id: b.billNo,
    billDate: b.date,
    totalAmount: b.grandTotal
  };
});

var admin = SL.getAdmin();
  
  var admin = SL.getAdmin();

  var hr = new Date().getHours();
  var greet = hr < 12 ? 'Good morning' : hr < 17 ? 'Good afternoon' : 'Good evening';
  document.getElementById('dashGreeting').textContent = greet + ', ' + admin.name.split(' ')[0];
  var totalUnits = products.reduce(function (s, p) { return s + p.availableQuantity; }, 0);
  document.getElementById('dashSub').textContent = new Date().toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + ' · ' + totalUnits + ' units across ' + products.length + ' products';

  var totalRev = bills.reduce(function (s, b) { return s + b.totalAmount; }, 0);
  var lowItems = products.filter(function (p) { return p.availableQuantity <= p.minStockLevel; }).sort(function (a, b) { return a.availableQuantity - b.availableQuantity; });

  document.getElementById('kpiGrid').innerHTML =
    '<div class="card"><div class="kpi-label">Total Products</div><div class="kpi-row"><span class="kpi-value">' + products.length + '</span><span class="kpi-trend">' + totalUnits + ' in stock</span></div></div>' +
    '<div class="card"><div class="kpi-label">Total Revenue</div><div class="kpi-row"><span class="kpi-value">' + SL.esc(SL.compactMoney(totalRev)) + '</span><span class="kpi-trend">+14.2% MoM</span></div></div>' +
    '<div class="card"><div class="kpi-label">Total Bills</div><div class="kpi-row"><span class="kpi-value">' + bills.length + '</span><span class="kpi-trend" style="color:#665D58;">Avg ' + SL.esc(SL.compactMoney(bills.length ? totalRev / bills.length : 0)) + '</span></div></div>' +
    '<a href="low_stock.php" class="card"><div class="kpi-label">Low Stock Items</div><div class="kpi-row"><span class="kpi-value" style="color:' + (lowItems.length ? '#A62D1F' : '#256343') + ';">' + lowItems.length + '</span><span class="kpi-trend warn">' + (lowItems.length ? 'Review alerts' : 'Healthy') + '</span></div></a>';

  var recent = bills.slice().sort(function (a, b) { return b.billDate.localeCompare(a.billDate); }).slice(0, 5);
  document.getElementById('recentBillsBody').innerHTML = recent.map(function (b) {
    return '<tr style="cursor:pointer;" data-id="' + SL.esc(b.id) + '"><td class="mono" style="font-size:12px;font-weight:600;">' + SL.esc(b.id) + '</td><td><strong>' + SL.esc(b.customerName) + '</strong></td><td class="tabular" style="color:#665D58;">' + SL.esc(b.billDate) + '</td><td>' + SL.esc(b.paymentMethod) + '</td><td class="num"><strong>' + SL.esc(SL.money(b.totalAmount)) + '</strong></td></tr>';
  }).join('');
  document.querySelectorAll('#recentBillsBody tr').forEach(function (tr) {
    tr.onclick = function () {
      var found = bills.find(function (b) { return b.id === tr.dataset.id; });
      if (found) SL.openInvoiceModal(found);
    };
  });

  document.getElementById('warnList').innerHTML = lowItems.length === 0
    ? '<p style="color:#665D58;font-size:13px;text-align:center;padding:24px 0;">All items are healthy.</p>'
    : lowItems.slice(0, 4).map(function (p) {
        var s = SL.stockStatus(p);
        return '<div style="padding:12px 0;border-bottom:1px solid #F0EAE1;">' +
          '<div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:6px;">' +
            '<div><strong style="font-size:13px;">' + SL.esc(p.name) + '</strong><div class="' + s.cls + '">' + s.label + ' &middot; Min ' + p.minStockLevel + '</div></div>' +
            '<strong class="tabular" style="font-size:13px;white-space:nowrap;">' + p.availableQuantity + ' left</strong>' +
          '</div>' +
          '<div class="progress"><div class="progress-bar" style="width:' + s.pct + '%;background:' + s.color + ';"></div></div>' +
        '</div>';
      }).join('');

  var top4 = products.slice().sort(function (a, b) { return b.soldCount - a.soldCount; }).slice(0, 4);
  document.getElementById('bestSellers').innerHTML = top4.map(function (p) {
    return '<a href="products.php" class="prod-card">' +
      '<div class="prod-img-wrap"><img src="' + SL.esc(p.image) + '" alt="' + SL.esc(p.name) + '"></div>' +
      '<div class="prod-body">' +
        '<div class="prod-meta">' + SL.esc(p.category) + ' &middot; ' + p.soldCount + ' sold</div>' +
        '<h4 class="prod-name">' + SL.esc(p.name) + '</h4>' +
        '<div class="prod-price-row"><span class="prod-price">' + SL.esc(SL.money(p.price)) + '</span><span class="prod-meta">' + p.availableQuantity + ' avail.</span></div>' +
      '</div>' +
    '</a>';
  }).join('');

  var revChart = null;
  function drawRev(range) {
    var labels = [], data = [];
    if (range === 'day') {
      var todaySum = bills.filter(function (b) { return b.billDate === SL.daysAgoISO(0); }).reduce(function (s, b) { return s + b.totalAmount; }, 0) || 18500;
      labels = ['10 AM', '12 PM', '2 PM', '4 PM', '6 PM', '8 PM'];
      data = [0.08, 0.16, 0.14, 0.22, 0.25, 0.15].map(function (w) { return Math.round(todaySum * w); });
    } else if (range === 'week') {
      for (var i = 6; i >= 0; i--) {
        var iso = SL.daysAgoISO(i);
        labels.push(new Date(iso + 'T00:00:00').toLocaleDateString('en-IN', { weekday: 'short' }));
        data.push(Math.round(bills.filter(function (b) { return b.billDate === iso; }).reduce(function (s, b) { return s + b.totalAmount; }, 0)));
      }
    } else {
      labels = ['Wk 1', 'Wk 2', 'Wk 3', 'Wk 4'];
      var buckets = [[27,21],[20,14],[13,7],[6,0]];
      data = buckets.map(function (bk) {
        var a = SL.daysAgoISO(bk[0]), b = SL.daysAgoISO(bk[1]);
        return Math.round(bills.filter(function (bl) { return bl.billDate >= a && bl.billDate <= b; }).reduce(function (s, bl) { return s + bl.totalAmount; }, 0));
      });
    }
    var sum = data.reduce(function (s, v) { return s + v; }, 0);
    document.getElementById('chartSub').textContent = SL.money(sum) + ' billed in selected ' + range;
    if (revChart) revChart.destroy();
    revChart = new Chart(document.getElementById('revChart'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{ label: 'Revenue', data: data, borderColor: '#C94A32', backgroundColor: 'rgba(242,107,80,0.18)', fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 4, pointBackgroundColor: '#C94A32' }]
      },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#F0EAE1' } }, x: { grid: { display: false } } } }
    });
  }
  drawRev('week');
  document.querySelectorAll('#rangeTabs .seg-btn').forEach(function (btn) {
    btn.onclick = function () {
      document.querySelectorAll('#rangeTabs .seg-btn').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      drawRev(btn.dataset.range);
    };
  });

  var catMap = {};
  products.forEach(function (p) { catMap[p.category] = (catMap[p.category] || 0) + p.availableQuantity; });
  new Chart(document.getElementById('catChart'), {
    type: 'bar',
    data: { labels: Object.keys(catMap).map(function (c) { return c.split(' ')[0]; }), datasets: [{ data: Object.values(catMap), backgroundColor: '#D7A54A', borderRadius: 6 }] },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, grid: { color: '#F0EAE1' } }, y: { grid: { display: false } } } }
  });
  });
</script>