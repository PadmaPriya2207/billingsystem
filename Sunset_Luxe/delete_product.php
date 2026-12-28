<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . '/db.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: products.php");
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    die("Invalid product ID.");
}

// Check whether the product exists
$check = $conn->prepare("
    SELECT product_id
    FROM products
    WHERE product_id = ?
");

$check->bind_param("i", $productId);
$check->execute();

$result = $check->get_result();
$product = $result->fetch_assoc();
$check->close();

if (!$product) {
    die("Product not found.");
}

// Check whether the product is used in existing bills
$billCheck = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM bill_items
    WHERE product_id = ?
");

$billCheck->bind_param("i", $productId);
$billCheck->execute();

$billResult = $billCheck->get_result();
$billData = $billResult->fetch_assoc();
$billCheck->close();

if ((int)$billData['total'] > 0) {
    die("
        <h3>Cannot delete this product.</h3>
        <p>This product is linked to existing invoices.</p>
        <a href='products.php'>Back to Products</a>
    ");
}

// Delete using prepared statement
$delete = $conn->prepare("
    DELETE FROM products
    WHERE product_id = ?
");

$delete->bind_param("i", $productId);

if ($delete->execute()) {
    $delete->close();
    $conn->close();

    header("Location: products.php?deleted=success");
    exit;
}

$delete->close();
$conn->close();

die("Unable to delete product.");
?>
