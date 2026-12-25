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

$id = (int)($_POST["product_id"] ?? 0);
$name = trim($_POST["product_name"] ?? "");
$category = trim($_POST["category"] ?? "");
$price = (float)($_POST["price"] ?? 0);
$quantity = (int)($_POST["quantity"] ?? 0);
$description = trim($_POST["description"] ?? "");

if ($id <= 0 || $name === "" || $category === "" || $price < 0 || $quantity < 0) {
    header("Location: products.php?error=invalid");
    exit;
}

$stmt = $conn->prepare(
    "UPDATE products
     SET product_name = ?,
         category = ?,
         price = ?,
         quantity = ?,
         available_quantity = ?,
         description = ?
     WHERE product_id = ?"
);

$stmt->bind_param(
    "ssdiisi",
    $name,
    $category,
    $price,
    $quantity,
    $quantity,
    $description,
    $id
);

if ($stmt->execute()) {
    header("Location: products.php?updated=1");
} else {
    header("Location: products.php?error=update");
}

$stmt->close();
$conn->close();
exit;
?>