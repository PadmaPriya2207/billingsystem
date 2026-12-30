
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: products.php");
    exit;
}

$productId = (int)($_POST["product_id"] ?? 0);

if ($productId <= 0) {
    header("Location: products.php?error=invalid");
    exit;
}

try {
    $stmt = $conn->prepare(
        "DELETE FROM products WHERE product_id = ?"
    );

    $stmt->bind_param("i", $productId);
    $stmt->execute();

    $stmt->close();
    $conn->close();

    header("Location: products.php?deleted=1");
    exit;

} catch (mysqli_sql_exception $e) {

    $conn->close();

    if ($e->getCode() == 1451) {
        header("Location: products.php?error=used");
    } else {
        header("Location: products.php?error=delete");
    }

    exit;
}
?>
