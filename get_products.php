<?php
require_once __DIR__ . "/db.php";

header("Content-Type: application/json");

$sql = "SELECT product_id, product_name, category, price, available_quantity, min_stock_level, image
       FROM products
       
       ORDER BY product_id DESC";
$result = $conn->query($sql);

$products = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            "id" => (int)$row["product_id"],
            "name" => $row["product_name"],
            "category" => $row["category"],
            "price" => (float)$row["price"],
            "quantity" => (int)$row["available_quantity"],
            "minStockLevel" => (int)$row["min_stock_level"],
            "image" => $row["image"]
        ];
    }
}

echo json_encode($products);
?>