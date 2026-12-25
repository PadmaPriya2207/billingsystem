
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";

$productId = (int)($_GET["id"] ?? 0);

if ($productId <= 0) {
    header("Location: products.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT * FROM products WHERE product_id = ?"
);
$stmt->bind_param("i", $productId);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

$stmt->close();

if (!$product) {
    header("Location: products.php");
    exit;
}

include __DIR__ . "/header.php";
?>

<div class="container mt-4">
    <h3>Product Details</h3>

    <div class="card p-4 mt-3">
        <?php if (!empty($product["image_path"])): ?>
            <img
                src="<?= htmlspecialchars($product["image_path"]) ?>"
                alt="Product Image"
                style="width:180px;height:180px;object-fit:contain;"
                class="mb-3"
            >
        <?php endif; ?>

        <p><strong>Product ID:</strong>
            <?= (int)$product["product_id"] ?></p>

        <p><strong>Product Name:</strong>
            <?= htmlspecialchars($product["product_name"]) ?></p>

        <p><strong>Category:</strong>
            <?= htmlspecialchars($product["category"]) ?></p>

        <p><strong>Price:</strong>
            ₹<?= htmlspecialchars($product["price"]) ?></p>

        <p><strong>Total Quantity:</strong>
            <?= (int)$product["quantity"] ?></p>

        <p><strong>Available Quantity:</strong>
            <?= (int)$product["available_quantity"] ?></p>

        <p><strong>Description:</strong>
            <?= htmlspecialchars($product["description"] ?? "No description") ?></p>

        <p><strong>Status:</strong>
            <?= htmlspecialchars($product["status"]) ?></p>

        <div class="mt-3">
            <a href="products.php" class="btn btn-secondary">
                Back to Products
            </a>

            <a href="edit_product.php?id=<?= (int)$product["product_id"] ?>"
               class="btn btn-success">
                Edit Product
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . "/footer.php"; ?>
