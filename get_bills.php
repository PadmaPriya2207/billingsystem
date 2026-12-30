
<?php
session_start();

require_once __DIR__ . "/config/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["admin_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$adminId = (int)$_SESSION["admin_id"];

$sql = "SELECT bill_id, customer_name, customer_phone, bill_date, total_amount, payment_method
        FROM bills
        WHERE admin_id = ?
        ORDER BY bill_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $adminId);
$stmt->execute();

$result = $stmt->get_result();
$bills = [];

while ($row = $result->fetch_assoc()) {
    $billId = (int)$row["bill_id"];

    $itemSql = "SELECT p.product_name, bi.quantity, bi.unit_price, bi.subtotal
                FROM bill_items bi
                LEFT JOIN products p ON bi.product_id = p.product_id
                WHERE bi.bill_id = ?";

    $itemStmt = $conn->prepare($itemSql);
    $itemStmt->bind_param("i", $billId);
    $itemStmt->execute();

    $itemResult = $itemStmt->get_result();
    $items = [];

    while ($item = $itemResult->fetch_assoc()) {
        $items[] = [
            "name" => $item["product_name"] ?? "Product",
            "price" => (float)$item["unit_price"],
            "qty" => (int)$item["quantity"],
            "subtotal" => (float)$item["subtotal"]
        ];
    }

    $itemStmt->close();

    $bills[] = [
       "billNo" => "INV-" . date("Y", strtotime($row["bill_date"])) . "-" . str_pad((string)$billId, 4, "0", STR_PAD_LEFT),
        "customerName" => $row["customer_name"],
        "customerPhone" => $row["customer_phone"],
        "date" => $row["bill_date"],
        "subtotal" => array_sum(array_column($items, "subtotal")),
"taxRate" => 18,
"taxAmount" => (float)$row["total_amount"] - array_sum(array_column($items, "subtotal")),
"discountAmount" => 0,
"grandTotal" => (float)$row["total_amount"],
"paymentMethod" => $row["payment_method"],
"paymentStatus" => "Paid",
"items" => $items
    ];
}

$stmt->close();

echo json_encode($bills);
?>
