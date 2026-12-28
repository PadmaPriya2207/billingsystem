/* SUNSET LUXE — Shared Data Store, Layout Shell & Helpers (VS Code Live Server Edition) */
(function () {
  var KEYS = {
    products: 'sl_ls_products_v1',
    bills: 'sl_ls_bills_v1',
    admin: 'sl_ls_admin_v1',
    settings: 'sl_ls_settings_v1',
    auth: 'sl_ls_auth_v1'
  };

  function daysAgoISO(days) {
    var d = new Date();
    d.setDate(d.getDate() - days);
    return d.toISOString().slice(0, 10);
  }

  var SEED_ADMIN = {
    id: 'ADM-01',
    name: 'Priya Nair',
    role: 'Store Director',
    email: 'priya@sunsetluxe.com',
    phone: '+91 98401 22480',
    avatar: 'images/admin-avatar.png'
  };

  var SEED_SETTINGS = {
    storeName: 'SUNSET LUXE',
    tagline: 'Modern Retail Atelier',
    address: '42 Khader Nawaz Khan Road, Nungambakkam, Chennai 600006',
    phone: '+91 44 2833 4910',
    email: 'hello@sunsetluxe.com',
    gstNumber: '33AABCS1429B1Z5',
    defaultTaxPercent: 12,
    currency: 'INR',
    lowStockThreshold: 8
  };

  var SEED_PRODUCTS = [
    {
      id: 'SL-101', name: 'Amber Glow Soy Candle', category: 'Fragrance', price: 1850,
      quantity: 60, availableQuantity: 34, minStockLevel: 12, image: 'images/amber-candle.jpg',
      description: 'Hand-poured botanical soy wax candle with warm amber, vanilla bean, and cedarwood.',
      soldCount: 84, updatedAt: daysAgoISO(1)
    },
    {
      id: 'SL-102', name: 'Fluted Travertine Ceramic Vase', category: 'Homeware', price: 3400,
      quantity: 32, availableQuantity: 6, minStockLevel: 10, image: 'images/ceramic-vase.jpg',
      description: 'Sculptural ribbed matte stoneware vase finished for dried botanicals or fresh stems.',
      soldCount: 52, updatedAt: daysAgoISO(2)
    },
    {
      id: 'SL-103', name: 'Sandalwood Botanical Diffuser', category: 'Fragrance', price: 2650,
      quantity: 48, availableQuantity: 28, minStockLevel: 10, image: 'images/reed-diffuser.jpg',
      description: 'Alcohol-free 200ml essential oil diffuser featuring Mysore sandalwood and amber.',
      soldCount: 69, updatedAt: daysAgoISO(0)
    },
    {
      id: 'SL-104', name: 'Siena Structured Leather Tote', category: 'Leather Goods', price: 8900,
      quantity: 20, availableQuantity: 3, minStockLevel: 8, image: 'images/leather-tote.jpg',
      description: 'Full-grain vegetable-tanned cognac leather carryall with minimalist gold hardware.',
      soldCount: 38, updatedAt: daysAgoISO(1)
    },
    {
      id: 'SL-105', name: 'Neroli & Apricot Linen Mist', category: 'Bath & Body', price: 1290,
      quantity: 45, availableQuantity: 19, minStockLevel: 10, image: 'images/reed-diffuser.jpg',
      description: 'Soft-spray home and fabric mist combining orange blossom and ripe apricot.',
      soldCount: 61, updatedAt: daysAgoISO(3)
    },
    {
      id: 'SL-106', name: 'Oval Sandstone Vanity Tray', category: 'Tableware', price: 2150,
      quantity: 28, availableQuantity: 5, minStockLevel: 8, image: 'images/ceramic-vase.jpg',
      description: 'Hand-honed natural stone plinth for organizing fragrances and everyday pieces.',
      soldCount: 44, updatedAt: daysAgoISO(4)
    },
    {
      id: 'SL-107', name: 'Spiced Cedar Travel Candle', category: 'Fragrance', price: 1450,
      quantity: 35, availableQuantity: 22, minStockLevel: 8, image: 'images/amber-candle.jpg',
      description: 'Compact studio candle crafted for travel bags and warm bedside glow.',
      soldCount: 29, updatedAt: daysAgoISO(5)
    },
    {
      id: 'SL-108', name: 'Whipped Shea & Clay Soap Trio', category: 'Bath & Body', price: 980,
      quantity: 50, availableQuantity: 0, minStockLevel: 12, image: 'images/leather-tote.jpg',
      description: 'Cold-process botanical bar soap trio wrapped in warm cotton rag paper.',
      soldCount: 77, updatedAt: daysAgoISO(0)
    }
  ];

  function buildBill(id, name, phone, daysAgo, method, discPct, taxPct, lines) {
    var subtotal = lines.reduce(function (s, l) { return s + l.qty * l.price; }, 0);
    var discAmt = Math.round(subtotal * discPct / 100);
    var taxAmt = Math.round((subtotal - discAmt) * taxPct / 100);
    return {
      id: id, customerName: name, customerPhone: phone, billDate: daysAgoISO(daysAgo),
      paymentMethod: method, status: 'Paid', discountPercent: discPct, discountAmount: discAmt,
      taxPercent: taxPct, taxAmount: taxAmt, subtotal: subtotal, totalAmount: (subtotal - discAmt) + taxAmt,
      items: lines.map(function (l) {
        return { productId: l.id, productName: l.name, category: l.cat, quantity: l.qty, unitPrice: l.price, subtotal: l.qty * l.price };
      })
    };
  }

  var SEED_BILLS = [
    buildBill('INV-2048', 'Ananya Deshmukh', '98405 11294', 0, 'UPI', 5, 12, [
      { id: 'SL-104', name: 'Siena Structured Leather Tote', cat: 'Leather Goods', qty: 1, price: 8900 },
      { id: 'SL-101', name: 'Amber Glow Soy Candle', cat: 'Fragrance', qty: 2, price: 1850 }
    ]),
    buildBill('INV-2047', 'Rohan Kulkarni', '98201 77431', 0, 'Card', 0, 12, [
      { id: 'SL-103', name: 'Sandalwood Botanical Diffuser', cat: 'Fragrance', qty: 2, price: 2650 },
      { id: 'SL-106', name: 'Oval Sandstone Vanity Tray', cat: 'Tableware', qty: 1, price: 2150 }
    ]),
    buildBill('INV-2046', 'Meera Subramanian', '94440 88210', 1, 'Cash', 0, 12, [
      { id: 'SL-102', name: 'Fluted Travertine Ceramic Vase', cat: 'Homeware', qty: 1, price: 3400 },
      { id: 'SL-105', name: 'Neroli & Apricot Linen Mist', cat: 'Bath & Body', qty: 2, price: 1290 }
    ]),
    buildBill('INV-2045', 'Kavita Krishnan', '99402 65319', 2, 'UPI', 10, 12, [
      { id: 'SL-104', name: 'Siena Structured Leather Tote', cat: 'Leather Goods', qty: 1, price: 8900 }
    ]),
    buildBill('INV-2044', 'Siddharth Rao', '98841 44092', 3, 'Card', 0, 12, [
      { id: 'SL-101', name: 'Amber Glow Soy Candle', cat: 'Fragrance', qty: 3, price: 1850 },
      { id: 'SL-108', name: 'Whipped Shea & Clay Soap Trio', cat: 'Bath & Body', qty: 2, price: 980 }
    ]),
    buildBill('INV-2043', 'Divya Menon', '97909 30118', 5, 'UPI', 5, 12, [
      { id: 'SL-103', name: 'Sandalwood Botanical Diffuser', cat: 'Fragrance', qty: 3, price: 2650 },
      { id: 'SL-102', name: 'Fluted Travertine Ceramic Vase', cat: 'Homeware', qty: 1, price: 3400 }
    ]),
    buildBill('INV-2042', 'Vikram Sethi', '98112 56044', 6, 'Card', 0, 12, [
      { id: 'SL-104', name: 'Siena Structured Leather Tote', cat: 'Leather Goods', qty: 2, price: 8900 }
    ]),
    buildBill('INV-2041', 'Nandini Iyer', '96001 92475', 11, 'Cash', 0, 12, [
      { id: 'SL-105', name: 'Neroli & Apricot Linen Mist', cat: 'Bath & Body', qty: 3, price: 1290 },
      { id: 'SL-107', name: 'Spiced Cedar Travel Candle', cat: 'Fragrance', qty: 2, price: 1450 }
    ]),
    buildBill('INV-2040', 'Arjun Chatterjee', '98300 71825', 18, 'UPI', 5, 12, [
      { id: 'SL-102', name: 'Fluted Travertine Ceramic Vase', cat: 'Homeware', qty: 2, price: 3400 },
      { id: 'SL-106', name: 'Oval Sandstone Vanity Tray', cat: 'Tableware', qty: 2, price: 2150 }
    ])
  ];

  function read(key, fallback) {
    try {
      var raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (e) {
      return fallback;
    }
  }
  function write(key, val) {
    try { localStorage.setItem(key, JSON.stringify(val)); } catch (e) {}
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function money(v) {
    var s = SL.getSettings();
    var num = Number(v) || 0;
    return s.currency === 'USD'
      ? new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num)
      : new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(num);
  }

  function compactMoney(v) {
    var s = SL.getSettings();
    var sym = s.currency === 'USD' ? '$' : '₹';
    if (s.currency === 'INR' && v >= 100000) return sym + (v / 100000).toFixed(2) + 'L';
    if (v >= 1000) return sym + (v / 1000).toFixed(1) + 'k';
    return sym + Math.round(v);
  }

  function stockStatus(p) {
    var min = Math.max(1, p.minStockLevel || 8);
    var ref = Math.max(p.quantity || 1, min * 2, 1);
    var pct = Math.min(100, Math.round((p.availableQuantity / ref) * 100));
    if (p.availableQuantity <= 0) return { key: 'out', label: 'Out of Stock', cls: 'st-out', color: '#C42B2B', pct: 0 };
    if (p.availableQuantity <= Math.max(2, Math.floor(min * 0.4))) return { key: 'critical', label: 'Critical Stock', cls: 'st-critical', color: '#D64531', pct: Math.max(8, pct) };
    if (p.availableQuantity <= min) return { key: 'low', label: 'Low Stock', cls: 'st-low', color: '#D7A54A', pct: Math.max(14, pct) };
    return { key: 'healthy', label: 'In Stock', cls: 'st-healthy', color: '#3A845C', pct: Math.max(20, pct) };
  }

  function toast(title, desc) {
    var wrap = document.getElementById('toastWrap');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'toastWrap';
      wrap.className = 'toast-wrap no-print';
      document.body.appendChild(wrap);
    }
    var el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = '<strong>' + esc(title) + '</strong>' + (desc ? '<div style="color:#665D58;margin-top:3px;font-size:12px;">' + esc(desc) + '</div>' : '');
    wrap.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3500);
  }

  function openInvoiceModal(bill) {
    var existing = document.getElementById('slInvoiceModal');
    if (existing) existing.remove();
    var s = SL.getSettings();
    var rows = bill.items.map(function (it) {
      return '<tr><td><strong>' + esc(it.productName) + '</strong><div style="font-size:11px;color:#665D58;">' + esc(it.productId) + ' &middot; ' + esc(it.category) + '</div></td>' +
        '<td class="num">' + it.quantity + '</td><td class="num">' + esc(money(it.unitPrice)) + '</td><td class="num"><strong>' + esc(money(it.subtotal)) + '</strong></td></tr>';
    }).join('');

    var wrap = document.createElement('div');
    wrap.id = 'slInvoiceModal';
    wrap.className = 'modal-backdrop open';
    wrap.innerHTML =
      '<div class="modal-box modal-lg">' +
        '<div class="card-head no-print" style="background:#F9F6F1;">' +
          '<strong>Tax Invoice &middot; <span class="mono">' + esc(bill.id) + '</span></strong>' +
          '<div style="display:flex;gap:8px;">' +
            '<button type="button" class="btn btn-secondary btn-sm" id="invDlBtn">Download</button>' +
            '<button type="button" class="btn btn-primary btn-sm" id="invPrintBtn">Print Invoice</button>' +
            '<button type="button" class="btn btn-ghost btn-sm" id="invCloseBtn">&times; Close</button>' +
          '</div>' +
        '</div>' +
        '<div id="invoicePrintArea" style="padding:32px;background:#fff;">' +
          '<div style="display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;">' +
            '<div>' +
              '<h2 style="margin:0;letter-spacing:0.08em;">' + esc(s.storeName) + '</h2>' +
              '<p style="margin:4px 0 0;font-size:12px;color:#665D58;">' + esc(s.address) + '</p>' +
              '<p style="margin:2px 0 0;font-size:12px;color:#665D58;">' + esc(s.phone) + ' &middot; GSTIN: ' + esc(s.gstNumber) + '</p>' +
            '</div>' +
            '<div style="text-align:right;">' +
              '<div style="font-size:12px;color:#665D58;">Tax Invoice</div>' +
              '<div class="mono" style="font-size:20px;font-weight:700;">' + esc(bill.id) + '</div>' +
              '<div style="font-size:12px;color:#665D58;">Date: ' + esc(bill.billDate) + '</div>' +
            '</div>' +
          '</div>' +
          '<hr style="border:none;border-top:1px solid #E8E1D7;margin:20px 0;">' +
          '<div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:20px;">' +
            '<div><div style="font-size:12px;color:#665D58;">Billed To</div><strong>' + esc(bill.customerName) + '</strong><div style="color:#665D58;">' + esc(bill.customerPhone) + '</div></div>' +
            '<div style="text-align:right;"><div style="font-size:12px;color:#665D58;">Payment</div><strong>' + esc(bill.paymentMethod) + ' &middot; <span style="color:#256343;">' + esc(bill.status) + '</span></strong></div>' +
          '</div>' +
          '<table><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Subtotal</th></tr></thead><tbody>' + rows + '</tbody></table>' +
          '<div style="max-width:280px;margin:20px 0 0 auto;font-size:14px;">' +
            '<div style="display:flex;justify-content:space-between;padding:4px 0;"><span style="color:#665D58;">Subtotal</span><span class="tabular">' + esc(money(bill.subtotal)) + '</span></div>' +
            '<div style="display:flex;justify-content:space-between;padding:4px 0;"><span style="color:#665D58;">Discount (' + bill.discountPercent + '%)</span><span class="tabular">- ' + esc(money(bill.discountAmount)) + '</span></div>' +
            '<div style="display:flex;justify-content:space-between;padding:4px 0;"><span style="color:#665D58;">GST (' + bill.taxPercent + '%)</span><span class="tabular">' + esc(money(bill.taxAmount)) + '</span></div>' +
            '<div style="display:flex;justify-content:space-between;padding:10px 0 0;margin-top:8px;border-top:2px solid #302B29;font-size:18px;font-weight:700;color:#C94A32;"><span>Grand Total</span><span class="tabular">' + esc(money(bill.totalAmount)) + '</span></div>' +
          '</div>' +
        '</div>' +
      '</div>';

    document.body.appendChild(wrap);
    wrap.addEventListener('click', function (e) { if (e.target === wrap) wrap.remove(); });
    document.getElementById('invCloseBtn').onclick = function () { wrap.remove(); };
    document.getElementById('invPrintBtn').onclick = function () { window.print(); };
    document.getElementById('invDlBtn').onclick = function () {
      var html = '<!doctype html><html><head><meta charset="utf-8"><title>' + esc(bill.id) + '</title></head><body style="font-family:system-ui;padding:24px;">' +
        document.getElementById('invoicePrintArea').innerHTML + '</body></html>';
      var blob = new Blob([html], { type: 'text/html' });
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = bill.id.toLowerCase() + '-invoice.html';
      a.click();
    };
  }

  function renderShell(activeId, title) {
    var admin = SL.getAdmin();
    var settings = SL.getSettings();
    var lowCount = SL.getProducts().filter(function (p) { return p.availableQuantity <= p.minStockLevel; }).length;

    var links = [
      { id: 'dashboard', href: 'dashboard.php', icon: 'fa-chart-pie', label: 'Dashboard' },
      { id: 'products', href: 'products.php', icon: 'fa-box-open', label: 'Products' },
      { id: 'add_product', href: 'add_product.php', icon: 'fa-square-plus', label: 'Add Product' },
      { id: 'billing', href: 'billing.php', icon: 'fa-file-invoice-dollar', label: 'Billing Studio' },
      { id: 'bills', href: 'bills.php', icon: 'fa-clock-rotate-left', label: 'Bill History' },
      { id: 'low_stock', href: 'low_stock.php', icon: 'fa-triangle-exclamation', label: 'Stock Intelligence', count: lowCount },
      { id: 'settings', href: 'settings.php', icon: 'fa-gear', label: 'Settings' }
    ];

    var navHtml = links.map(function (l) {
      return '<a href="' + l.href + '" class="nav-link' + (activeId === l.id ? ' active' : '') + '">' +
        '<span class="nav-link-inner"><i class="fa-solid ' + l.icon + '"></i><span>' + l.label + '</span></span>' +
        (l.count ? '<span class="nav-count">' + l.count + '</span>' : '') +
      '</a>';
    }).join('');

    var logoSvg = '<svg width="20" height="20" viewBox="0 0 40 40" fill="none"><path d="M9 26.5H31" stroke="#D7A54A" stroke-width="2.2" stroke-linecap="round"/><path d="M12.5 26.5C12.5 22.36 15.86 19 20 19C24.14 19 27.5 22.36 27.5 26.5" fill="#F26B50"/><path d="M20 10.5V14.5" stroke="#FFB28D" stroke-width="2.2" stroke-linecap="round"/></svg>';

    var sidebarEl = document.getElementById('slSidebar');
    if (sidebarEl) {
      sidebarEl.innerHTML =
        '<div class="sidebar-brand"><span class="brand-mark">' + logoSvg + '</span><span class="brand-text">' + esc(settings.storeName) + '</span></div>' +
        '<nav class="sidebar-nav">' + navHtml + '</nav>' +
        '<div class="sidebar-footer">' +
          '<div class="sidebar-profile"><img src="' + esc(admin.avatar) + '" alt="' + esc(admin.name) + '" class="avatar-sm"><div><div class="admin-name">' + esc(admin.name) + '</div><div class="admin-role">' + esc(admin.role) + '</div></div></div>' +
          '<a href="index.php" class="nav-link logout-link" id="logoutBtn"><span class="nav-link-inner"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></span></a>' +
        '</div>';
    }

    var topbarEl = document.getElementById('slTopbar');
    if (topbarEl) {
      var dateStr = new Date().toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
      topbarEl.innerHTML =
        '<div class="topbar-left">' +
          '<button type="button" class="icon-btn mobile-toggle" id="mobMenuBtn" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>' +
          '<h1 class="page-title">' + esc(title) + '</h1>' +
        '</div>' +
        '<div class="search-wrap"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="globalSearchInput" class="search-input" placeholder="Search products, invoices, customers..."></div>' +
        '<div class="topbar-right">' +
          '<span class="topbar-date">' + esc(dateStr) + '</span>' +
          '<a href="low_stock.php" class="icon-btn" title="Stock Alerts"><i class="fa-regular fa-bell"></i>' + (lowCount ? '<span class="notif-badge">' + lowCount + '</span>' : '') + '</a>' +
          '<a href="settings.php" class="profile-chip"><img src="' + esc(admin.avatar) + '" alt="' + esc(admin.name) + '" class="avatar-sm"><div class="profile-meta"><div class="admin-name">' + esc(admin.name) + '</div><div class="admin-role">' + esc(admin.role) + '</div></div></a>' +
        '</div>';
    }

    var footerEl = document.getElementById('slFooter');
    if (footerEl) {
      footerEl.innerHTML = '<span>&copy; ' + new Date().getFullYear() + ' ' + esc(settings.storeName) + ' &middot; Smart Billing &amp; Inventory</span><span>Works directly in VS Code Live Server</span>';
    }

    var overlay = document.getElementById('slOverlay');
    var mobBtn = document.getElementById('mobMenuBtn');
    if (mobBtn && sidebarEl && overlay) {
      mobBtn.onclick = function () { sidebarEl.classList.add('open'); overlay.classList.add('open'); };
      overlay.onclick = function () { sidebarEl.classList.remove('open'); overlay.classList.remove('open'); };
    }

    var gs = document.getElementById('globalSearchInput');
    if (gs) {
      gs.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && gs.value.trim()) {
          window.location.href = 'products.php?q=' + encodeURIComponent(gs.value.trim());
        }
      });
    }
  }

  window.SL = {
    CATEGORIES: ['Fragrance', 'Homeware', 'Leather Goods', 'Bath & Body', 'Tableware', 'Stationery'],
    getProducts: function () { return read(KEYS.products, SEED_PRODUCTS.slice()); },
    saveProducts: function (list) { write(KEYS.products, list); },
    getBills: function () { return read(KEYS.bills, SEED_BILLS.slice()); },
    saveBills: function (list) { write(KEYS.bills, list); },
    getAdmin: function () { return read(KEYS.admin, Object.assign({}, SEED_ADMIN)); },
    saveAdmin: function (a) { write(KEYS.admin, a); },
    getSettings: function () { return read(KEYS.settings, Object.assign({}, SEED_SETTINGS)); },
    saveSettings: function (s) { write(KEYS.settings, s); },
    resetAll: function () {
      write(KEYS.products, SEED_PRODUCTS.slice());
      write(KEYS.bills, SEED_BILLS.slice());
      write(KEYS.admin, Object.assign({}, SEED_ADMIN));
      write(KEYS.settings, Object.assign({}, SEED_SETTINGS));
    },
    daysAgoISO: daysAgoISO,
    esc: esc,
    money: money,
    compactMoney: compactMoney,
    stockStatus: stockStatus,
    toast: toast,
    openInvoiceModal: openInvoiceModal,
    renderShell: renderShell
  };
})();
