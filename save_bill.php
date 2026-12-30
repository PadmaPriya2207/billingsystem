
<?php
session_start();

header("Content-Type: application/json");

require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION["admin_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$adminId = (int)$_SESSION["admin_id"];

$data = json_decode(file_get_contents("php://input"), true);

if (
    !$data ||
    empty($data["customerName"]) ||
    empty($data["customerPhone"]) ||
    empty($data["items"]) ||
    !is_array($data["items"])
) {
    echo json_encode([
        "success" => false,
        "message" => "Customer name, phone and bill items are required."
    ]);
    exit;
}

$customerName = trim($data["customerName"]);
$customerPhone = trim($data["customerPhone"]);
$billDate = $data["date"] ?? date("Y-m-d");
$totalAmount = (float)($data["grandTotal"] ?? 0);
$paymentMethod = $data["paymentMethod"] ?? "Cash";

try {

    $conn->begin_transaction();

    // Save bill details
    $stmt = $conn->prepare(
        "INSERT INTO bills
        (admin_id, customer_name, customer_phone, bill_date, total_amount, payment_method)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "isssds",
        $adminId,
        $customerName,
        $customerPhone,
        $billDate,
        $totalAmount,
        $paymentMethod
    );

    if (!$stmt->execute()) {
        throw new Exception("Bill insert failed: " . $stmt->error);
    }

    $billId = $conn->insert_id;
    $stmt->close();

    // Save bill items and update available stock
    foreach ($data["items"] as $item) {

        $productId = (int)($item["productId"] ?? 0);
        $quantity = (int)($item["qty"] ?? 0);

        if ($productId <= 0 || $quantity <= 0) {
            throw new Exception("Invalid product or quantity.");
        }

        // Check available stock
        $check = $conn->prepare(
            "SELECT price, available_quantity
             FROM products
             WHERE product_id = ?
             FOR UPDATE"
        );

        $check->bind_param("i", $productId);
        $check->execute();

        $result = $check->get_result();
        $product = $result->fetch_assoc();

        $check->close();

        if (!$product || $quantity > (int)$product["available_quantity"]) {
            throw new Exception("Insufficient stock for a selected product.");
        }

        $unitPrice = (float)$product["price"];
        $subtotal = $unitPrice * $quantity;

        // Insert bill item
        $itemStmt = $conn->prepare(
            "INSERT INTO bill_items
            (bill_id, product_id, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?)"
        );

        $itemStmt->bind_param(
            "iiidd",
            $billId,
            $productId,
            $quantity,
            $unitPrice,
            $subtotal
        );

        $itemStmt->execute();
        $itemStmt->close();

        // Deduct available stock
        $update = $conn->prepare(
            "UPDATE products
             SET available_quantity = available_quantity - ?
             WHERE product_id = ?"
        );

        $update->bind_param("ii", $quantity, $productId);
        $update->execute();
        $update->close();
    }

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Bill saved successfully!",
        "billId" => $billId
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>
