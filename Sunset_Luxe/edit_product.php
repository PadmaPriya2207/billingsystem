<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . '/db.php';

$pageTitle = 'Edit Product';
$activePage = 'products';

$id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);

if ($id <= 0) {
    die("Invalid product ID.");
}

// Fetch existing product
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found.");
}

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $productName = trim($_POST['product_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $availableQuantity = (int)($_POST['available_quantity'] ?? 0);
    $minStock = (int)($_POST['min_stock_level'] ?? 8);
    $description = trim($_POST['description'] ?? '');
    $image = trim($_POST['image'] ?? '');

    $allowedCategories = [
        'Fragrance',
        'Homeware',
        'Leather Goods',
        'Bath & Body',
        'Tableware',
        'Stationery'
    ];

    if (
        $productName === '' ||
        !in_array($category, $allowedCategories, true) ||
        $price <= 0 ||
        $quantity < 0 ||
        $availableQuantity < 0 ||
        $availableQuantity > $quantity ||
        $minStock < 0 ||
        $description === ''
    ) {
        $errorMessage = "Please enter valid product details. Available quantity cannot exceed total quantity.";

    } else {

        $update = $conn->prepare("
            UPDATE products
            SET product_name = ?,
                category = ?,
                price = ?,
                quantity = ?,
                available_quantity = ?,
                min_stock_level = ?,
                description = ?,
                image = ?
            WHERE product_id = ?
        ");

        $update->bind_param(
            "ssdiiissi",
            $productName,
            $category,
            $price,
            $quantity,
            $availableQuantity,
            $minStock,
            $description,
            $image,
            $id
        );

        if ($update->execute()) {

            $successMessage = "Product updated successfully!";

            // Refresh displayed values
            $product['product_name'] = $productName;
            $product['category'] = $category;
            $product['price'] = $price;
            $product['quantity'] = $quantity;
            $product['available_quantity'] = $availableQuantity;
            $product['min_stock_level'] = $minStock;
            $product['description'] = $description;
            $product['image'] = $image;

        } else {
            $errorMessage = "Unable to update product: " . $update->error;
        }

        $update->close();
    }
}

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include __DIR__ . '/header.php';
?>

<div class="card" style="padding:25px;max-width:800px;">

    <h2 style="margin-bottom:20px;">Edit Product</h2>

    <?php if ($successMessage !== ''): ?>
        <div class="alert alert-success">
            <?php echo clean($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error">
            <?php echo clean($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_product.php?id=<?php echo $id; ?>">

        <input type="hidden" name="product_id" value="<?php echo $id; ?>">

        <div style="margin-bottom:16px;">
            <label>Product Name</label>
            <input type="text" name="product_name"
                   class="field-input"
                   value="<?php echo clean($product['product_name']); ?>"
                   required>
        </div>

        <div style="margin-bottom:16px;">
            <label>Category</label>
            <select name="category" class="field-select" required>
                <?php
                $categories = [
                    'Fragrance',
                    'Homeware',
                    'Leather Goods',
                    'Bath & Body',
                    'Tableware',
                    'Stationery'
                ];

                foreach ($categories as $cat):
                ?>
                    <option value="<?php echo clean($cat); ?>"
                        <?php echo $product['category'] === $cat ? 'selected' : ''; ?>>
                        <?php echo clean($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-bottom:16px;">
            <label>Price (₹)</label>
            <input type="number" name="price"
                   class="field-input"
                   step="0.01" min="0.01"
                   value="<?php echo clean($product['price']); ?>"
                   required>
        </div>

        <div style="margin-bottom:16px;">
            <label>Total Quantity</label>
            <input type="number" name="quantity"
                   class="field-input"
                   min="0"
                   value="<?php echo (int)$product['quantity']; ?>"
                   required>
        </div>

        <div style="margin-bottom:16px;">
            <label>Available Quantity</label>
            <input type="number" name="available_quantity"
                   class="field-input"
                   min="0"
                   value="<?php echo (int)$product['available_quantity']; ?>"
                   required>
        </div>

        <div style="margin-bottom:16px;">
            <label>Minimum Stock Level</label>
            <input type="number" name="min_stock_level"
                   class="field-input"
                   min="0"
                   value="<?php echo (int)$product['min_stock_level']; ?>"
                   required>
        </div>

        <div style="margin-bottom:16px;">
            <label>Description</label>
            <textarea name="description"
                      class="field-input"
                      rows="4"
                      required><?php echo clean($product['description']); ?></textarea>
        </div>

        <div style="margin-bottom:20px;">
            <label>Product Image Path</label>
            <input type="text" name="image"
                   class="field-input"
                   value="<?php echo clean($product['image']); ?>">
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">

            <button type="submit" class="btn btn-primary">
                Update Product
            </button>

            <a href="products.php" class="btn btn-secondary">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php include __DIR__ . '/footer.php'; ?>
