<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Login — LedgerPro Billing &amp; Inventory</title>
    <meta name="description" content="Sign in to LedgerPro Billing &amp; Inventory Management System to manage products, stock, customer billing, and invoice history." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/style.css" />
  </head>
  <body data-page="login">
    <main class="login-shell">
      <!-- Left Architectural Brand Panel (Desktop) -->
      <section class="login-visual" aria-label="LedgerPro overview">
        <img
          src="images/login-workspace.jpg"
          alt="Organized retail inventory workspace with navy shelving"
          class="login-visual-img"
        />
        <div class="login-visual-scrim" aria-hidden="true"></div>

        <div class="login-visual-content">
          <a href="index.php" class="brand-lockup brand-lockup-light">
            <img src="images/logo.svg" alt="LedgerPro logo" width="36" height="36" />
            <span class="brand-name">LedgerPro</span>
          </a>
        </div>

        <div class="login-visual-content">
          <h1 class="login-visual-headline mb-3">
            Streamlined billing and inventory control for growing shops.
          </h1>
          <p class="login-visual-copy mb-0">
            Track stock quantities, generate tax-ready customer invoices in seconds,
            and review every transaction from one unified dashboard.
          </p>

          <div class="login-feature-row">
            <div class="login-feature-item">
              <strong>Live Stock Tracking</strong>
              <span>Instant low-stock alerts</span>
            </div>
            <div class="login-feature-item">
              <strong>Auto Invoice Math</strong>
              <span>GST, discounts &amp; print view</span>
            </div>
            <div class="login-feature-item">
              <strong>Complete History</strong>
              <span>Searchable bill records</span>
            </div>
          </div>
        </div>
      </section>

      <!-- Right Login Form Panel -->
      <section class="login-panel">
        <div class="login-card">
          <div class="d-lg-none mb-4">
            <a href="index.php" class="brand-lockup">
              <img src="images/logo.svg" alt="LedgerPro logo" width="34" height="34" />
              <span class="brand-name">LedgerPro</span>
            </a>
          </div>

          <div class="mb-4">
            <h2 class="h3 mb-1" style="font-weight:700;">Admin Sign In</h2>
            <p class="mb-0" style="color:var(--text-muted); font-size:0.9rem;">
              Enter your administrator credentials to open the workspace.
            </p>
          </div>

          <div id="loginError" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>

          <form id="loginForm" action="login.php" method="POST">
            <div class="mb-3">
              <label for="loginEmail" class="form-label">Email address</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input
                  type="email"
                  id="loginEmail"
                  name="email"
                  class="form-control"
                  placeholder="admin@ledgerpro.in"
                  autocomplete="username"
                  required
                />
              </div>
            </div>

            <div class="mb-3">
              <label for="loginPassword" class="form-label">Password</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input
                  type="password"
                  id="loginPassword"
                  name="password"
                  class="form-control"
                  placeholder="Enter your password"
                  autocomplete="current-password"
                  required
                />
                <button
                  type="button"
                  id="togglePasswordBtn"
                  class="btn btn-outline-secondary"
                  aria-label="Show password"
                >
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="rememberMe" />
                <label class="form-check-label small" for="rememberMe" style="color:var(--text-secondary);">
                  Remember me
                </label>
              </div>
              <button
                type="button"
                id="fillDemoBtn"
                class="btn btn-link btn-sm p-0 text-decoration-none"
                style="color:var(--accent); font-weight:500;"
              >
                Use demo login
              </button>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
              Login to Dashboard
              <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </form>

          <div class="demo-hint mt-4">
            <div class="fw-semibold mb-1" style="color:var(--navy-900);">
              Frontend demonstration mode
            </div>
            <div>
              Demo email: <span class="font-mono-num">admin@ledgerpro.in</span><br />
           
            </div>
            <div class="mt-2 pt-2" style="border-top:1px solid var(--border); font-size:0.78rem; color:var(--text-muted);">
              No real authentication or database is active in this stage. Sample records are stored temporarily in browser localStorage.
            </div>
          </div>

          <div class="mt-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size:0.78rem; color:var(--text-muted);">
            <span>&copy; 2026 LedgerPro</span>
            <a href="Billing_Inventory_System.zip" download class="text-decoration-none" style="color:var(--accent); font-weight:500;">
              <i class="bi bi-file-earmark-zip me-1"></i>Download Source ZIP
            </a>
          </div>
        </div>
      </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
  </body>
</html>
