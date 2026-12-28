<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . '/db.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid product ID.");
}

$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE product_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found.");
}

$pageTitle = 'View Product';
$activePage = 'products';

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

include __DIR__ . '/header.php';

$image = !empty($product['image'])
    ? $product['image']
    : 'images/amber-candle.jpg';
?>

<div class="card" style="padding:25px;max-width:850px;">

    <h2 style="margin-bottom:20px;">Product Details</h2>

    <div style="display:flex;gap:25px;flex-wrap:wrap;">

        <div style="width:250px;max-width:100%;">
            <img
                src="<?php echo clean($image); ?>"
                alt="<?php echo clean($product['product_name']); ?>"
                onerror="this.src='images/amber-candle.jpg';"
                style="width:100%;height:250px;object-fit:cover;border-radius:12px;"
            >
        </div>

        <div style="flex:1;min-width:230px;">

            <h3><?php echo clean($product['product_name']); ?></h3>

            <p><strong>Product ID:</strong> SL-<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?></p>

            <p><strong>Category:</strong> <?php echo clean($product['category']); ?></p>

            <p><strong>Price:</strong> ₹<?php echo number_format((float)$product['price'], 2); ?></p>

            <p><strong>Total Quantity:</strong> <?php echo (int)$product['quantity']; ?></p>

            <p><strong>Available Quantity:</strong> <?php echo (int)$product['available_quantity']; ?></p>

            <p><strong>Minimum Stock Level:</strong> <?php echo (int)$product['min_stock_level']; ?></p>

            <p><strong>Description:</strong><br>
                <?php echo nl2br(clean($product['description'])); ?>
            </p>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;">

                <a href="edit_product.php?id=<?php echo $id; ?>" class="btn btn-primary">
                    Edit Product
                </a>

                <a href="products.php" class="btn btn-secondary">
                    Back to Products
                </a>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/footer.php'; ?>
