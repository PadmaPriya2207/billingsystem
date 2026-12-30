
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: archived_products.php");
    exit;
}

$productId = (int)($_POST["product_id"] ?? 0);

if ($productId <= 0) {
    header("Location: archived_products.php?error=invalid");
    exit;
}

$stmt = $conn->prepare(
    "UPDATE products SET status = 'active' WHERE product_id = ?"
);

$stmt->bind_param("i", $productId);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();

    header("Location: archived_products.php?restored=1");
    exit;
}

$stmt->close();
$conn->close();

header("Location: archived_products.php?error=restore");
exit;
?>

