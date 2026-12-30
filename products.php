
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";
$successMessage = "";
$errorMessage = "";
if (isset($_GET["deleted"])) {
    $successMessage = "Product deleted successfully.";
}
if (isset($_GET["updated"])) {
    $successMessage = "Product updated successfully!";
}

if (isset($_GET["error"])) {
    if ($_GET["error"] === "used") {
        $errorMessage = "This product is already used in existing bills. It cannot be deleted.";
    } elseif ($_GET["error"] === "invalid") {
        $errorMessage = "Invalid product selected.";
    } else {
        $errorMessage = "Unable to delete product.";
    }
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_product"])) {

    $name = trim($_POST["prodName"] ?? "");
    $category = trim($_POST["prodCategory"] ?? "");
    $price = (float)($_POST["prodPrice"] ?? 0);
    $quantity = (int)($_POST["prodQty"] ?? 0);
    $description = trim($_POST["prodDesc"] ?? "");
    $imagePath = "";

    if ($name === "" || $category === "" || $price < 0 || $quantity < 0) {
        $errorMessage = "Please enter valid product details.";
    } else {

        // Optional image upload
        if (isset($_FILES["prodImage"]) && $_FILES["prodImage"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["prodImage"]["error"] !== UPLOAD_ERR_OK) {
                $errorMessage = "Image upload failed.";
            } elseif ($_FILES["prodImage"]["size"] > 1572864) {
                $errorMessage = "Image must be below 1.5 MB.";
            } else {
                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $fileType = mime_content_type($_FILES["prodImage"]["tmp_name"]);

                if (!isset($allowedTypes[$fileType])) {
                    $errorMessage = "Only JPG, PNG and WebP images are allowed.";
                } else {
                    $uploadDir = __DIR__ . "/uploads/";

                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $fileName = uniqid("product_", true) . "." . $allowedTypes[$fileType];

                    if (move_uploaded_file($_FILES["prodImage"]["tmp_name"], $uploadDir . $fileName)) {
                        $imagePath = "uploads/" . $fileName;
                    } else {
                        $errorMessage = "Could not save uploaded image.";
                    }
                }
            }
        }

        if ($errorMessage === "") {
            $sql = "INSERT INTO products
                    (product_name, category, price, quantity, available_quantity, description, image_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt) {
                $stmt->bind_param(
                    "ssdiiss",
                    $name,
                    $category,
                    $price,
                    $quantity,
                    $quantity,
                    $description,
                    $imagePath
                );

                if ($stmt->execute()) {
                    $successMessage = "Product added successfully!";
                } else {
                    $errorMessage = "Error saving product: " . $stmt->error;
                }

                $stmt->close();
            } else {
                $errorMessage = "Database query preparation failed.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Product Management — LedgerPro Billing &amp; Inventory</title>
    <meta name="description" content="Add, edit, delete, search, and filter products with live image upload preview and stock status tracking." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="css/style.css" />
  </head>
  <body data-page="products">
    <div class="app-layout">
      <!-- Shared Collapsible Sidebar -->
       <style>
.app-sidebar .sidebar-link:not(.active),
.app-sidebar .sidebar-link:not(.active) span,
.app-sidebar .sidebar-link:not(.active) i {
    color: #263445 !important;
    opacity: 1 !important;
}
</style>
      <aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-label="Main navigation">
        <div class="offcanvas-header d-lg-none">
          <a href="dashboard.php" class="brand-lockup brand-lockup-light">
            <img src="images/logo.svg" alt="LedgerPro logo" width="32" height="32" />
            <span class="brand-name">LedgerPro</span>
          </a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close navigation"></button>
        </div>

        <div class="sidebar-brand-bar d-none d-lg-flex">
          <a href="dashboard.php" class="brand-lockup brand-lockup-light">
            <img src="images/logo.svg" alt="LedgerPro logo" width="34" height="34" />
            <span class="brand-name">LedgerPro</span>
          </a>
        </div>

        <div class="sidebar-section-label">Workspace</div>
        <ul class="sidebar-nav">
          <li>
            <a href="dashboard.php" class="sidebar-link">
              <i class="bi bi-grid-1x2"></i>
              <span>Dashboard</span>
            </a>
          </li>
          <li>
            <a href="products.php" class="sidebar-link active" aria-current="page">
              <i class="bi bi-box-seam"></i>
              <span>Products</span>
            </a>
          </li>
          <li>
            <a href="billing.php" class="sidebar-link">
              <i class="bi bi-receipt-cutoff"></i>
              <span>Billing</span>
            </a>
          </li>
          <li>
            <a href="bills.php" class="sidebar-link">
              <i class="bi bi-clock-history"></i>
              <span>Bill History</span>
            </a>
          </li>
        </ul>

        <div class="sidebar-footer">
          <button type="button" class="sidebar-link sidebar-footer-btn" data-action="reset-demo">
            <i class="bi bi-arrow-counterclockwise"></i>
            <span>Reset Demo Data</span>
          </button>
          <a href="index.php" class="sidebar-link" data-action="logout">
            <i class="bi bi-box-arrow-left"></i>
            <span>Logout</span>
          </a>
          <div class="sidebar-meta">
            Demo data uses localStorage (planned for PHP &amp; MySQL).
          </div>
        </div>
      </aside>

      <!-- Main Column -->
      <div class="app-main">
        <header class="app-topbar">
          <div class="d-flex align-items-center gap-3 min-w-0">
            <button
              class="btn btn-outline-secondary btn-icon d-lg-none"
              type="button"
              data-bs-toggle="offcanvas"
              data-bs-target="#appSidebar"
              aria-controls="appSidebar"
              aria-label="Open navigation menu"
            >
              <i class="bi bi-list fs-5"></i>
            </button>
            <div class="topbar-breadcrumb">
              <a href="dashboard.html" class="text-decoration-none" style="color:var(--text-muted);">LedgerPro</a>
              <span aria-hidden="true">/</span>
              <strong>Products</strong>
            </div>
          </div>

          <div class="d-flex align-items-center gap-3 flex-shrink-0">
            <a href="billing.html" class="btn btn-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
              <i class="bi bi-plus-lg"></i>
              <span>New Bill</span>
            </a>
            <div class="topbar-profile">
              <img src="images/admin-avatar.png.png" alt="Administrator profile" class="topbar-avatar" />
              <div class="d-none d-md-block">
                <div class="topbar-user-name" data-user-name>Arjun Nair</div>
                <div class="topbar-user-role">Administrator</div>
              </div>
            </div>
          </div>
        </header>

        <main class="app-content">
          <div class="page-header">
            <div>
              <h1 class="page-title">Product Management</h1>
              <p class="page-subtitle">Add, edit, search, and maintain stock levels across your catalog.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="small" style="color:var(--text-muted);" id="productCountLabel">Showing 0 products</span>
            </div>
          </div>

          <!-- Add / Edit Product Form -->
          <section class="surface-card mb-4" aria-labelledby="productFormTitle">
            <div class="surface-card-header">
              <div>
                <h2 class="surface-card-title" id="productFormTitle">Add New Product</h2>
                <p class="surface-card-subtitle">Changes save immediately in browser localStorage for demonstration.</p>
              </div>
              <button type="button" id="cancelEditBtn" class="btn btn-outline-secondary btn-sm d-none">
                Cancel Edit
              </button>
            </div>
            <div class="surface-card-body">
            <?php if ($successMessage !== ""): ?>
<div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ""): ?>
<div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
<?php endif; ?>  
            <form id="productForm" method="POST" action="products.php" enctype="multipart/form-data" novalidate>
                <input type="hidden" id="editProductId" value="" />
                <div class="row g-3">
                  <div class="col-12 col-md-6 col-xl-4">
                    <label for="prodName" class="form-label">Product Name <span class="text-danger">*</span></label>
                    <input type="text" id="prodName" name="prodName" class="form-control" placeholder="e.g., Wireless Ergonomic Mouse" required />

                  <div class="col-12 col-md-6 col-xl-3">
                    <label for="prodCategory" class="form-label">Category <span class="text-danger">*</span></label>
                    <select id="prodCategory" name="prodCategory" class="form-select" required></select>
                  </div>

                  <div class="col-6 col-md-6 col-xl-2">
                    <label for="prodPrice" class="form-label">Price (&#8377;) <span class="text-danger">*</span></label>
                    <input type="number" id="prodPrice" name="prodPrice" class="form-control num" placeholder="0.00" min="0" step="0.01" required />
                  </div>

                  <div class="col-6 col-md-6 col-xl-3">
                    <label for="prodQty" class="form-label">Available Quantity <span class="text-danger">*</span></label>
                    <input type="number" id="prodQty" name="prodQty" class="form-control num" placeholder="0" min="0" step="1" required />
                  </div>

                  <div class="col-12 col-lg-7">
                    <label for="prodDesc" class="form-label">Product Description</label>
                    <textarea id="prodDesc" name="prodDesc" class="form-control" rows="2" placeholder="Short specifications, brand, or warranty notes…"></textarea>
                  </div>

                  <div class="col-12 col-lg-5">
                    <label for="prodImage" class="form-label">Product Image Preview</label>
                    <div class="upload-preview-box">
                      <div id="imagePreviewWrap">
                        <span class="upload-preview-empty"><i class="bi bi-image"></i></span>
                      </div>
                      <div class="flex-grow-1 min-w-0">
                        <input type="file" id="prodImage" name="prodImage" class="form-control form-control-sm" accept="image/*" />
                        <div class="d-flex align-items-center justify-content-between mt-1">
                          <span style="font-size:0.74rem; color:var(--text-muted);">JPG, PNG or WebP (max 1.5 MB)</span>
                          <button type="button" id="clearImageBtn" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" style="font-size:0.75rem;">
                            Remove
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4 pt-3" style="border-top:1px solid var(--border);">
                  <button type="submit" id="saveProductBtn" name="save_product" value="1" class="btn btn-primary">
                    <i class="bi bi-check2 me-1"></i>Save Product
                  </button>
                  <button type="button" id="resetProductBtn" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                  </button>
                </div>
              </form>
            </div>
          </section>

          <!-- Product List Table -->
          <section class="surface-card" aria-label="Product catalog list">
            <div class="surface-card-header">
              <div class="d-flex flex-wrap align-items-center gap-2 w-100">
                <div class="input-group" style="max-width:320px;">
                  <span class="input-group-text"><i class="bi bi-search"></i></span>
                  <input type="search" id="productSearch" class="form-control" placeholder="Search by name, ID or category…" aria-label="Search products" />
                </div>

                <select id="categoryFilter" class="form-select" style="width:auto; min-width:165px;" aria-label="Filter by category"></select>

                <select id="stockFilter" class="form-select" style="width:auto; min-width:145px;" aria-label="Filter by stock status">
                  <option value="all">All Stock Status</option>
                  <option value="in">In Stock</option>
                  <option value="low">Low Stock</option>
                  <option value="out">Out of Stock</option>
               </select>

<select id="sortProducts" class="form-select" style="width:auto; min-width:170px;">
    <option value="newest">Newest First</option>
    <option value="oldest">Oldest First</option>
    <option value="name-asc">Name: A to Z</option>
    <option value="name-desc">Name: Z to A</option>
    <option value="price-low">Price: Low to High</option>
    <option value="price-high">Price: High to Low</option>
    <option value="qty-low">Quantity: Low to High</option>
    <option value="qty-high">Quantity: High to Low</option>
</select>

</div>
            </div>

            <div class="table-responsive">
              <table class="table data-table">
                <thead>
                  <tr
    data-product-row
    data-id="<?= (int)$product['product_id'] ?>"
    data-name="<?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>"
    data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
    data-price="<?= (float)$product['price'] ?>"
    data-qty="<?= (int)$product['available_quantity'] ?>"
>
                    <th>Product</th>
                    <th>Category</th>
                    <th class="num">Price</th>
                    <th class="num">Qty</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
               <tbody id="productsTableBody">
<?php
$result = $conn->query("
    SELECT product_id, product_name, category, price,
           quantity, available_quantity, image_path, description
    FROM products
WHERE status = 'active'
ORDER BY product_id DESC
");
if ($result && $result->num_rows > 0):
    while ($product = $result->fetch_assoc()):
?>

<tr
    data-product-row
    data-id="<?= (int)$product['product_id'] ?>"
    data-name="<?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>"
    data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
    data-price="<?= (float)$product['price'] ?>"
    data-qty="<?= (int)$product['available_quantity'] ?>"
>
    <td>
        <div style="display:flex; align-items:center; gap:12px;">

            <?php
            $productImage = "";

if (stripos($product['product_name'], 'mouse') !== false) {
    $productImage = "images/product-mouse.jpg";
}
elseif (stripos($product['product_name'], 'printer') !== false) {
    $productImage = "images/product-printer.jpg";
}
elseif (stripos($product['product_name'], 'hub') !== false) {
    $productImage = "images/product-hub.jpg";
}
elseif (stripos($product['product_name'], 'keyboard') !== false) {
    $productImage = "images/product-keyboard.jpg";
}
?>

            <?php if ($productImage != ""): ?>
                <img src="<?= htmlspecialchars($productImage) ?>"
                     alt="Product"
                     style="width:55px;height:55px;object-fit:contain;border-radius:8px;">
            <?php endif; ?>

            <div>
                <strong><?= htmlspecialchars($product['product_name']) ?></strong>
                <br>
                <small>ID #<?= (int)$product['product_id'] ?></small>
            </div>

        </div>
    </td>
    <td><?= htmlspecialchars($product['category']) ?></td>

    <td class="num">
        ₹<?= number_format((float)$product['price'], 2) ?>
    </td>

    <td class="num">
        <?= (int)$product['available_quantity'] ?>
    </td>

    <td>
        <?= (int)$product['available_quantity'] > 0
            ? '<span class="badge bg-success">In Stock</span>'
            : '<span class="badge bg-danger">Out of Stock</span>' ?>
    </td>

    

        
<!-- View Button -->
 <td class="text-end" style="white-space: nowrap;">
<a href="view_product.php?id=<?= (int)$product['product_id'] ?>"
   class="btn btn-outline-primary btn-sm">
    <i class="bi bi-eye"></i> View
</a>

<!-- Edit Button -->
<a href="edit_product.php?id=<?= (int)$product['product_id'] ?>"
   class="btn btn-outline-success btn-sm">
    <i class="bi bi-pencil"></i> Edit
</a>

<!-- Delete Button -->
<form method="POST" action="delete_product.php"
      style="display:inline;"
      onsubmit="return confirm('Are you sure you want to delete this product?');">

    <input type="hidden" name="product_id"
           value="<?= (int)$product['product_id'] ?>">

    <button type="submit" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-trash"></i> Delete
    </button>
</form>

<!-- Archive Button -->
<form method="POST" action="archive_product.php"
      style="display:inline;"
      onsubmit="return confirm('Are you sure you want to archive this product?');">

    <input type="hidden" name="product_id"
           value="<?= (int)$product['product_id'] ?>">

    <button type="submit" class="btn btn-outline-warning btn-sm">
        <i class="bi bi-archive"></i> Archive
    </button>
</form>
    </td>
</tr>


<?php
    endwhile;
else:
?>
<tr>
    <td colspan="6" class="text-center">No products found.</td>
</tr>
<?php endif; ?>
</tbody>
              </table>
            </div>
          </section>
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
    <span id="paginationInfo" class="small text-muted"></span>

    <div class="d-flex gap-2 align-items-center">
        <button type="button" id="prevPage" class="btn btn-outline-secondary btn-sm">
            Previous
        </button>

        <span id="pageInfo" class="small"></span>

        <button type="button" id="nextPage" class="btn btn-outline-secondary btn-sm">
            Next
        </button>
    </div>
</div>

          <footer class="app-footer">
            <span>LedgerPro Billing &amp; Inventory Management System</span>
            <span>Static Frontend Prototype &middot; Temporary localStorage Data</span>
          </footer>
        </main>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteProductModal" tabindex="-1" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="deleteProductModalLabel">Delete product?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-secondary">
            Are you sure you want to remove <strong id="deleteProductName" class="text-dark">this product</strong> from inventory? This action updates the demo localStorage catalog.
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmDeleteProductBtn">Delete Product</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Reset Demo Data Confirmation Modal -->
    <div class="modal fade" id="resetDemoModal" tabindex="-1" aria-labelledby="resetDemoModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="resetDemoModalLabel">Reset demonstration data?</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-secondary">
            This restores the original sample products and bill history in your browser's localStorage. Any new edits you made will be replaced.
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-navy" id="confirmResetDemoBtn">Restore Sample Data</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
document.addEventListener("DOMContentLoaded", function () {
    const tbody = document.getElementById("productsTableBody");
    if (!tbody) return;

    const search = document.getElementById("productSearch");
    const categoryFilter = document.getElementById("categoryFilter");
    const stockFilter = document.getElementById("stockFilter");
    const sortSelect = document.getElementById("sortProducts");

    const countLabel = document.getElementById("productCountLabel");
    const paginationInfo = document.getElementById("paginationInfo");
    const pageInfo = document.getElementById("pageInfo");
    const prevButton = document.getElementById("prevPage");
    const nextButton = document.getElementById("nextPage");

    if (!search || !categoryFilter || !stockFilter || !sortSelect ||
        !paginationInfo || !pageInfo || !prevButton || !nextButton) return;

    const rows = Array.from(tbody.querySelectorAll("tr[data-product-row]"));
    const rowsPerPage = 5;
    let currentPage = 1;

    categoryFilter.innerHTML = '<option value="all">All Categories</option>';

    const categories = [...new Set(rows.map(row => row.dataset.category))].sort();

    categories.forEach(category => {
        const option = document.createElement("option");
        option.value = category;
        option.textContent = category;
        categoryFilter.appendChild(option);
    });

    function updateProducts() {
        const searchText = search.value.toLowerCase().trim();
        const selectedCategory = categoryFilter.value;
        const selectedStock = stockFilter.value;

        let filteredRows = rows.filter(row => {
            const name = row.dataset.name.toLowerCase();
            const category = row.dataset.category.toLowerCase();
            const id = row.dataset.id;
            const qty = Number(row.dataset.qty);

            const matchesSearch = name.includes(searchText) ||
                category.includes(searchText) || id.includes(searchText);

            const matchesCategory = selectedCategory === "all" ||
                selectedCategory.toLowerCase() === category;

            let matchesStock = true;
            if (selectedStock === "in") matchesStock = qty > 5;
            if (selectedStock === "low") matchesStock = qty > 0 && qty <= 5;
            if (selectedStock === "out") matchesStock = qty === 0;

            return matchesSearch && matchesCategory && matchesStock;
        });

        filteredRows.sort((a, b) => {
            const nameA = a.dataset.name.toLowerCase();
            const nameB = b.dataset.name.toLowerCase();
            const priceA = Number(a.dataset.price);
            const priceB = Number(b.dataset.price);
            const qtyA = Number(a.dataset.qty);
            const qtyB = Number(b.dataset.qty);
            const idA = Number(a.dataset.id);
            const idB = Number(b.dataset.id);

            switch (sortSelect.value) {
                case "name-asc": return nameA.localeCompare(nameB);
                case "name-desc": return nameB.localeCompare(nameA);
                case "price-low": return priceA - priceB;
                case "price-high": return priceB - priceA;
                case "qty-low": return qtyA - qtyB;
                case "qty-high": return qtyB - qtyA;
                case "oldest": return idA - idB;
                default: return idB - idA;
            }
        });

        const totalPages = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));
        currentPage = Math.min(currentPage, totalPages);

        rows.forEach(row => row.style.display = "none");

        const start = (currentPage - 1) * rowsPerPage;
        const visibleRows = filteredRows.slice(start, start + rowsPerPage);

        visibleRows.forEach(row => {
            row.style.display = "";
            tbody.appendChild(row);
        });

        let emptyRow = document.getElementById("noSearchResults");
        if (filteredRows.length === 0) {
            if (!emptyRow) {
                emptyRow = document.createElement("tr");
                emptyRow.id = "noSearchResults";
                emptyRow.innerHTML =
                    '<td colspan="6" class="text-center py-4">No products found.</td>';
                tbody.appendChild(emptyRow);
            }
        } else if (emptyRow) {
            emptyRow.remove();
        }

        const showingFrom = filteredRows.length ? start + 1 : 0;
        const showingTo = Math.min(start + rowsPerPage, filteredRows.length);

        paginationInfo.textContent =
            `Showing ${showingFrom}-${showingTo} of ${filteredRows.length}`;
        pageInfo.textContent = `Page ${currentPage} of ${totalPages}`;

        if (countLabel) countLabel.textContent = `Showing ${filteredRows.length} products`;

        prevButton.disabled = currentPage === 1;
        nextButton.disabled = currentPage === totalPages;
    }

    [search, categoryFilter, stockFilter, sortSelect].forEach(control => {
        control.addEventListener(
            control === search ? "input" : "change",
            () => {
                currentPage = 1;
                updateProducts();
            }
        );
    });

    prevButton.addEventListener("click", () => {
        if (currentPage > 1) {
            currentPage--;
            updateProducts();
        }
    });

    nextButton.addEventListener("click", () => {
        currentPage++;
        updateProducts();
    });

    updateProducts();
});
</script>
  </body>
</html>
