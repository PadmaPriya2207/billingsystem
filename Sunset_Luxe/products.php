<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . '/db.php';

$pageTitle = 'Product Catalogue';
$activePage = 'products';

$categories = [
    'Fragrance',
    'Homeware',
    'Leather Goods',
    'Bath & Body',
    'Tableware',
    'Stationery'
];

$searchQuery = trim($_GET['q'] ?? '');
$selectedCategory = $_GET['category'] ?? 'All';
$sortKey = $_GET['sort'] ?? 'popular';

if (!in_array($selectedCategory, array_merge(['All'], $categories), true)) {
    $selectedCategory = 'All';
}

$allowedSorts = ['popular', 'name', 'price-asc', 'price-desc', 'stock-asc'];

if (!in_array($sortKey, $allowedSorts, true)) {
    $sortKey = 'popular';
}

$products = [];
$errorMessage = '';

$sql = "SELECT product_id, product_name, category, price,
               quantity, available_quantity, min_stock_level,
               description, image
        FROM products";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
} else {
    $errorMessage = 'Unable to retrieve products from database.';
}

// SEARCH AND CATEGORY FILTER

$products = array_filter($products, function ($p) use ($searchQuery, $selectedCategory) {

    $matchesCategory = (
        $selectedCategory === 'All' ||
        $p['category'] === $selectedCategory
    );

    $searchText = strtolower(
        $p['product_name'] . ' ' .
        $p['product_id'] . ' ' .
        $p['category']
    );

    $matchesSearch = (
        $searchQuery === '' ||
        strpos($searchText, strtolower($searchQuery)) !== false
    );

    return $matchesCategory && $matchesSearch;
});

// SORT PRODUCTS

usort($products, function ($a, $b) use ($sortKey) {

    switch ($sortKey) {

        case 'name':
            return strcasecmp($a['product_name'], $b['product_name']);

        case 'price-asc':
            return $a['price'] <=> $b['price'];

        case 'price-desc':
            return $b['price'] <=> $a['price'];

        case 'stock-asc':
            return $a['available_quantity'] <=> $b['available_quantity'];

        default:
            return $b['product_id'] <=> $a['product_id'];
    }
});

$totalProducts = count($products);
// PAGINATION

$productsPerPage = 8;

$currentPage = max(1, (int)($_GET['page'] ?? 1));

$totalPages = max(1, (int)ceil($totalProducts / $productsPerPage));

$currentPage = min($currentPage, $totalPages);

$startIndex = ($currentPage - 1) * $productsPerPage;

$pageProducts = array_slice($products, $startIndex, $productsPerPage);

include __DIR__ . '/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">

    <p id="prodCountText" style="margin:0;color:#665D58;font-size:14px;">
        <?php echo $totalProducts; ?> products displayed
    </p>

    <a href="add_product.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Add Product
    </a>

</div>

<?php if ($errorMessage !== ''): ?>

    <div class="alert alert-error">
        <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php endif; ?>

<div class="card mb-6" style="padding:16px;">

    <form method="GET" action="products.php">

        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">

            <div class="search-wrap" style="max-width:360px;">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="q"
                    id="searchBox"
                    class="search-input"
                    value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Search by product name or ID..."
                >

            </div>

            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">

                <select name="sort" id="sortSelect" class="field-select" style="width:auto;background:#F9F6F1;">

                    <option value="popular" <?php echo $sortKey === 'popular' ? 'selected' : ''; ?>>
                        Sort: Newest First
                    </option>

                    <option value="name" <?php echo $sortKey === 'name' ? 'selected' : ''; ?>>
                        Sort: Name (A-Z)
                    </option>

                    <option value="price-asc" <?php echo $sortKey === 'price-asc' ? 'selected' : ''; ?>>
                        Sort: Price Low-High
                    </option>

                    <option value="price-desc" <?php echo $sortKey === 'price-desc' ? 'selected' : ''; ?>>
                        Sort: Price High-Low
                    </option>

                    <option value="stock-asc" <?php echo $sortKey === 'stock-asc' ? 'selected' : ''; ?>>
                        Sort: Lowest Stock
                    </option>

                </select>

                <button type="submit" class="btn btn-primary">
                    Apply
                </button>

                <a href="products.php" class="btn btn-secondary">
                    Reset
                </a>

            </div>

        </div>

        <div class="cat-bar" id="catBar">

            <button
                type="submit"
                name="category"
                value="All"
                class="cat-btn <?php echo $selectedCategory === 'All' ? 'active' : ''; ?>"
            >
                All
            </button>

            <?php foreach ($categories as $cat): ?>

                <button
                    type="submit"
                    name="category"
                    value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"
                    class="cat-btn <?php echo $selectedCategory === $cat ? 'active' : ''; ?>"
                >
                    <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                </button>

            <?php endforeach; ?>

        </div>

    </form>

</div>

<div style="display:flex;justify-content:flex-end;margin-bottom:15px;gap:8px;">

    <button type="button" class="btn btn-secondary" id="gridBtn">
        <i class="fa-solid fa-grip"></i> Grid
    </button>

    <button type="button" class="btn btn-secondary" id="listBtn">
        <i class="fa-solid fa-list"></i> List
    </button>

</div>

<?php if ($totalProducts === 0): ?>

    <div class="card" style="text-align:center;padding:48px;">

        <i class="fa-solid fa-box-open" style="font-size:35px;color:#C94A32;"></i>

        <h3>No matching products</h3>

        <p style="color:#665D58;">
            Add a new product or try another search.
        </p>

        <a href="add_product.php" class="btn btn-primary">
            Add Your First Product
        </a>

    </div>

<?php else: ?>

    <!-- GRID VIEW -->

    <div class="grid grid-4" id="productGrid">

        <?php foreach ($pageProducts as $product): ?>

            <?php
                $available = (int)$product['available_quantity'];
                $minimum = (int)$product['min_stock_level'];

                if ($available === 0) {
                    $status = 'Out of Stock';
                    $statusColor = '#B42318';
                } elseif ($available <= $minimum) {
                    $status = 'Low Stock';
                    $statusColor = '#B7791F';
                } else {
                    $status = 'In Stock';
                    $statusColor = '#16804A';
                }

                $image = !empty($product['image'])
                    ? $product['image']
                    : 'images/amber-candle.jpg';
            ?>

            <article class="prod-card">

                <div class="prod-img-wrap">

                    <img
                        src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                        onerror="this.src='images/amber-candle.jpg';"
                    >

                </div>

                <div class="prod-body">

                    <div class="prod-meta">

                        <span class="mono">
                            SL-<?php echo str_pad($product['product_id'], 5, '0', STR_PAD_LEFT); ?>
                        </span>

                        &middot;

                        <?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?>

                    </div>

                    <h3 class="prod-name">
                        <?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </h3>

                    <div class="prod-price-row">

                        <span class="prod-price">
                            &#8377;<?php echo number_format((float)$product['price'], 2); ?>
                        </span>

                        <span style="color:<?php echo $statusColor; ?>;font-size:12px;font-weight:600;">
                            <?php echo $status; ?>
                        </span>

                    </div>

                    <div class="prod-meta tabular" style="margin-top:6px;">
                        Available: <?php echo $available; ?>
                        / Total: <?php echo (int)$product['quantity']; ?>
                    </div>

                    <p style="font-size:12px;color:#665D58;margin-top:8px;">
                        <?php echo htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <div style="display:flex;gap:6px;margin-top:15px;flex-wrap:wrap;">

    <a href="view_product.php?id=<?php echo (int)$product['product_id']; ?>"
       class="btn btn-secondary btn-sm">
        View
    </a>

    <a href="edit_product.php?id=<?php echo (int)$product['product_id']; ?>"
       class="btn btn-primary btn-sm">
        Edit
    </a>

    <form method="POST" action="delete_product.php"
          onsubmit="return confirm('Are you sure you want to delete this product?');">

        <input type="hidden" name="product_id"
               value="<?php echo (int)$product['product_id']; ?>">

        <button type="submit" class="btn btn-secondary btn-sm">
            Delete
        </button>

    </form>

</div>
                </div>

            </article>

        <?php endforeach; ?>

    </div>


    <!-- LIST VIEW -->

    <div class="card card-flush" id="productList" style="display:none;">

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>ID</th>
                        <th>Category</th>
                        <th class="num">Price</th>
                        <th class="num">Total</th>
                        <th class="num">Available</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($products as $product): ?>

                        <?php
                            $available = (int)$product['available_quantity'];
                            $minimum = (int)$product['min_stock_level'];

                            if ($available === 0) {
                                $status = 'Out of Stock';
                                $statusColor = '#B42318';
                            } elseif ($available <= $minimum) {
                                $status = 'Low Stock';
                                $statusColor = '#B7791F';
                            } else {
                                $status = 'In Stock';
                                $statusColor = '#16804A';
                            }

                            $image = !empty($product['image'])
                                ? $product['image']
                                : 'images/amber-candle.jpg';
                        ?>

                        <tr>

                            <td>
                                <div style="display:flex;align-items:center;gap:12px;">

                                    <img
                                        class="thumb-sm"
                                        src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="Product"
                                        onerror="this.src='images/amber-candle.jpg';"
                                    >

                                    <strong>
                                        <?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </strong>

                                </div>
                            </td>

                            <td class="mono">
                                SL-<?php echo str_pad($product['product_id'], 5, '0', STR_PAD_LEFT); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td class="num">
                                &#8377;<?php echo number_format((float)$product['price'], 2); ?>
                            </td>

                            <td class="num">
                                <?php echo (int)$product['quantity']; ?>
                            </td>

                            <td class="num">
                                <?php echo $available; ?>
                            </td>

                            <td>
                                <span style="color:<?php echo $statusColor; ?>;font-weight:600;">
                                    <?php echo $status; ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>
<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:center;gap:8px;align-items:center;margin:25px 0;flex-wrap:wrap;">

    <?php if ($currentPage > 1): ?>
        <a class="btn btn-secondary"
           href="?<?php echo http_build_query(['q'=>$searchQuery,'category'=>$selectedCategory,'sort'=>$sortKey,'page'=>$currentPage-1]); ?>">
            Previous
        </a>
    <?php endif; ?>

    <span>Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></span>

    <?php if ($currentPage < $totalPages): ?>
        <a class="btn btn-primary"
           href="?<?php echo http_build_query(['q'=>$searchQuery,'category'=>$selectedCategory,'sort'=>$sortKey,'page'=>$currentPage+1]); ?>">
            Next
        </a>
    <?php endif; ?>

</div>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>

<script>

const grid = document.getElementById('productGrid');
const list = document.getElementById('productList');

document.getElementById('gridBtn').onclick = function () {

    if (grid) grid.style.display = 'grid';

    if (list) list.style.display = 'none';

};

document.getElementById('listBtn').onclick = function () {

    if (grid) grid.style.display = 'none';

    if (list) list.style.display = 'block';

};
// PASTE THE SORTING CODE HERE
const sortSelect = document.getElementById('sortSelect');
const searchBox = document.getElementById('searchBox');

if (searchBox) {
    let searchTimer;

    searchBox.addEventListener('input', function () {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            const params = new URLSearchParams(window.location.search);
            params.set('q', searchBox.value);
            params.delete('page');

            window.location.search = params.toString();
        }, 400);
    });
}
// LIVE PRODUCT SEARCH
const searchBox = document.getElementById('searchBox');

if (searchBox) {
    let searchTimer;

    searchBox.addEventListener('input', function () {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(async function () {
            const response = await fetch(
                'search_products.php?q=' + encodeURIComponent(searchBox.value)
            );

            const products = await response.json();

            const grid = document.getElementById('productGrid');

            if (grid) {
                grid.innerHTML = '';

                products.forEach(function (product) {
                    const card = document.createElement('div');
                    card.className = 'prod-card';

                    const name = document.createElement('h3');
                    name.textContent = product.product_name;

                    const category = document.createElement('p');
                    category.textContent = product.category;

                    const price = document.createElement('p');
                    price.textContent = '₹' + product.price;

                    card.append(name, category, price);
                    grid.appendChild(card);
                });
            }
        }, 300);
    });
}
// PASTE THE SORTING CODE HERE
const sortSelect = document.getElementById('sortSelect');

if (sortSelect) {
    sortSelect.addEventListener('change', function () {
        this.form.submit();
    });
}

</script>
