<?php
require_once 'auth.php';
?>
<?php
// low_stock.php — Full Sunset Luxe Stock Intelligence (Reusable includes, No Database)
$pageTitle = 'Stock Intelligence';
$activePage = 'low_stock';
include __DIR__ . '/header.php';
?>
<section class="grid grid-4 mb-6" id="stockStats"></section>

<div class="card mb-6" style="padding:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
  <div class="search-wrap" style="max-width:340px;">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input type="search" id="stockSearch" class="search-input" placeholder="Search products to monitor...">
  </div>
  <div class="segmented" id="sevTabs">
    <button type="button" class="seg-btn active" data-sev="alerts">Needs Action</button>
    <button type="button" class="seg-btn" data-sev="critical">Critical Only</button>
    <button type="button" class="seg-btn" data-sev="all">All Stock</button>
  </div>
</div>

<div class="card card-flush" id="stockList"></div>

<div class="modal-backdrop" id="restockModal">
  <div class="modal-box" style="max-width:400px;padding:24px;">
    <h3 style="margin:0 0 8px;">Restock Inventory</h3>
    <p id="restockText" style="color:#665D58;font-size:13px;margin:0 0 18px;"></p>
    <form id="restockForm">
      <input type="hidden" id="restockId">
      <div class="form-group">
        <label for="restockQty">Units to Add</label>
        <input id="restockQty" type="number" min="1" value="20" class="field-input tabular" required>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" class="btn btn-secondary" id="restockCancel">Cancel</button>
        <button type="submit" class="btn btn-primary">Confirm Restock</button>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var sev = 'alerts';

    function updateBadgeCount(count) {
      document.querySelectorAll('.notif-badge, .nav-count').forEach(function (el) {
        el.textContent = count;
        el.style.display = count > 0 ? '' : 'none';
      });
    }

    async function render() {
      var response = await fetch("get_products.php");
var dbProducts = await response.json();

var products = SL.getProducts().map(function (p) {
    var dbProduct = dbProducts.find(function (item) {
    return item.name.trim().toLowerCase() === p.name.trim().toLowerCase();
});
    return Object.assign({}, p, {
        image: dbProduct ? dbProduct.image : p.image
    });
});
      var low = 0, crit = 0, out = 0, reorderVal = 0;
      products.forEach(function (p) {
        var s = SL.stockStatus(p);
        if (s.key !== 'healthy') { low++; reorderVal += p.price * Math.max(p.minStockLevel * 2 - p.availableQuantity, 5); }
        if (s.key === 'critical' || s.key === 'out') crit++;
        if (s.key === 'out') out++;
      });

      updateBadgeCount(low);

      document.getElementById('stockStats').innerHTML =
        '<div class="card"><div class="kpi-label">Low-Stock Products</div><div class="kpi-value" style="margin-top:10px;color:#8C5B0A;">' + low + '</div></div>' +
        '<div class="card"><div class="kpi-label">Critical / Out</div><div class="kpi-value" style="margin-top:10px;color:#A62D1F;">' + crit + '</div></div>' +
        '<div class="card"><div class="kpi-label">Sold Out SKUs</div><div class="kpi-value" style="margin-top:10px;">' + out + '</div></div>' +
        '<div class="card"><div class="kpi-label">Suggested Reorder</div><div class="kpi-value" style="margin-top:10px;font-size:24px;">' + SL.esc(SL.money(reorderVal)) + '</div></div>';

      var q = document.getElementById('stockSearch').value.trim().toLowerCase();
      var list = products.filter(function (p) {
        var s = SL.stockStatus(p);
        var mq = !q || p.name.toLowerCase().includes(q) || p.id.toLowerCase().includes(q);
        var ms = sev === 'all' || (sev === 'alerts' && s.key !== 'healthy') || (sev === 'critical' && (s.key === 'critical' || s.key === 'out'));
        return mq && ms;
      }).sort(function (a, b) { return a.availableQuantity - b.availableQuantity; });

      var box = document.getElementById('stockList');
      if (!list.length) {
        box.innerHTML = '<div style="padding:44px;text-align:center;"><h3>Inventory is healthy</h3><p style="color:#665D58;">No products match this filter.</p></div>';
        return;
      }

      box.innerHTML = list.map(function (p) {
        var s = SL.stockStatus(p);
        var urgent = s.key === 'out' || s.key === 'critical';
        return '<div style="padding:18px 24px;border-bottom:1px solid #F0EAE1;display:flex;align-items:center;gap:20px;flex-wrap:wrap;' + (urgent ? 'background:#FEF7F5;' : '') + '">' +
          '<div style="display:flex;align-items:center;gap:14px;min-width:240px;flex:1;">' +
            '<img class="thumb-md" src="' + SL.esc(p.image) + '" alt="' + SL.esc(p.name) + '">' +
            '<div><div style="font-size:12px;color:#665D58;">' + SL.esc(p.id) + ' &middot; ' + SL.esc(p.category) + '</div><strong>' + SL.esc(p.name) + '</strong><div class="' + s.cls + '">' + s.label + '</div></div>' +
          '</div>' +
          '<div style="flex:1;min-width:220px;">' +
            '<div style="display:flex;justify-content:space-between;font-size:12px;color:#665D58;margin-bottom:6px;" class="tabular"><span>Available: <strong style="color:#302B29;">' + p.availableQuantity + '</strong></span><span>Min Level: <strong style="color:#302B29;">' + p.minStockLevel + '</strong></span></div>' +
            '<div class="progress"><div class="progress-bar" style="width:' + s.pct + '%;background:' + s.color + ';"></div></div>' +
          '</div>' +
          '<button type="button" class="btn ' + (urgent ? 'btn-primary' : 'btn-secondary') + ' btn-sm" data-restock="' + SL.esc(p.id) + '"><i class="fa-solid fa-boxes-stacked"></i> Restock</button>' +
        '</div>';
      }).join('');

      box.querySelectorAll('[data-restock]').forEach(function (btn) {
        btn.onclick = function () {
          var p = SL.getProducts().find(function (x) { return x.id === btn.dataset.restock; });
          if (!p) return;
          document.getElementById('restockId').value = p.id;
          document.getElementById('restockText').textContent = 'Add stock units to ' + p.name + ' (currently ' + p.availableQuantity + ' available).';
          document.getElementById('restockQty').value = Math.max(15, p.minStockLevel * 2);
          document.getElementById('restockModal').classList.add('open');
        };
      });
    }

    document.getElementById('stockSearch').oninput = render;
    document.querySelectorAll('#sevTabs .seg-btn').forEach(function (b) {
      b.onclick = function () {
        document.querySelectorAll('#sevTabs .seg-btn').forEach(function (x) { x.classList.remove('active'); });
        b.classList.add('active');
        sev = b.dataset.sev;
        render();
      };
    });
    document.getElementById('restockCancel').onclick = function () { document.getElementById('restockModal').classList.remove('open'); };
    document.getElementById('restockForm').onsubmit = function (e) {
      e.preventDefault();
      var id = document.getElementById('restockId').value;
      var add = Math.max(1, parseInt(document.getElementById('restockQty').value, 10) || 0);
      var updated = SL.getProducts().map(function (p) {
        return p.id === id ? Object.assign({}, p, { quantity: p.quantity + add, availableQuantity: p.availableQuantity + add }) : p;
      });
      SL.saveProducts(updated);
      document.getElementById('restockModal').classList.remove('open');
      SL.toast('Stock replenished', 'Added ' + add + ' units.');
      render();
    };
    render();
  });
</script>
<?php include __DIR__ . '/footer.php'; ?>