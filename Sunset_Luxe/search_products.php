
<?php
require_once 'auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$search = trim($_GET['q'] ?? '');

$stmt = $conn->prepare("
    SELECT product_id, product_name, category, price,
           quantity, available_quantity, min_stock_level,
           description, image
    FROM products
    WHERE product_name LIKE ?
       OR CAST(product_id AS CHAR) LIKE ?
       OR category LIKE ?
    ORDER BY product_id DESC
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Search query failed.']);
    exit;
}

$term = '%' . $search . '%';

$stmt->bind_param("sss", $term, $term, $term);
$stmt->execute();

$result = $stmt->get_result();
$products = [];

while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

echo json_encode($products);

$stmt->close();
$conn->close();
