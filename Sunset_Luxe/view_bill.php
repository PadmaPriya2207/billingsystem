<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . "/db.php";

$billId = (int)($_GET["id"] ?? 0);

if ($billId <= 0) {
    die("Invalid invoice ID.");
}

// Fetch bill details
$stmt = $conn->prepare("
    SELECT *
    FROM bills
    WHERE bill_id = ?
");

$stmt->bind_param("i", $billId);
$stmt->execute();

$billResult = $stmt->get_result();
$bill = $billResult->fetch_assoc();
$stmt->close();

if (!$bill) {
    die("Invoice not found.");
}

// Fetch purchased products
$itemStmt = $conn->prepare("
    SELECT
        bi.quantity,
        bi.unit_price,
        bi.subtotal,
        p.product_name,
        p.category
    FROM bill_items bi
    INNER JOIN products p
        ON bi.product_id = p.product_id
    WHERE bi.bill_id = ?
");

$itemStmt->bind_param("i", $billId);
$itemStmt->execute();

$items = $itemStmt->get_result();

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - Sunset Luxe</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #fff8f4;
            font-family: Arial, sans-serif;
            padding: 30px 15px;
            color: #49352f;
        }

        .invoice-container {
            max-width: 850px;
            margin: auto;
            background: white;
            padding: 40px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .brand {
            color: #b66b55;
            font-size: 30px;
            font-weight: bold;
        }

        .invoice-title {
            color: #b66b55;
            letter-spacing: 2px;
        }

        .table thead th {
            background: #f8e7df;
            color: #604238;
        }

        .total-box {
            background: #fff3ed;
            padding: 20px;
            border-radius: 10px;
            max-width: 350px;
            margin-left: auto;
        }

        .grand-total {
            font-size: 23px;
            font-weight: bold;
            color: #a6533e;
        }

        .print-btn {
            background: #b66b55;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 7px;
        }

        .print-btn:hover {
            background: #914d3b;
            color: white;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .invoice-container {
                box-shadow: none;
                padding: 10px;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>

<div class="invoice-container">

    <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">

        <div>
            <div class="brand">SUNSET LUXE</div>
            <p class="text-muted mb-0">Luxury Shopping Experience</p>
        </div>

        <div class="text-end">
            <h3 class="invoice-title">INVOICE</h3>
            <strong>INV-<?php echo str_pad($bill["bill_id"], 6, "0", STR_PAD_LEFT); ?></strong>
            <p class="mb-0">
                Date: <?php echo clean($bill["bill_date"]); ?>
            </p>
        </div>

    </div>

    <hr>

    <div class="row mb-4">

        <div class="col-md-6">
            <h6 class="text-muted">BILL TO</h6>
            <h5><?php echo clean($bill["customer_name"]); ?></h5>
            <p>Phone: <?php echo clean($bill["customer_phone"]); ?></p>
        </div>

        <div class="col-md-6 text-md-end">
            <h6 class="text-muted">PAYMENT DETAILS</h6>
            <p class="mb-1">
                Method: <strong><?php echo clean($bill["payment_method"]); ?></strong>
            </p>
            <p class="mb-0">
                Status: <strong>Paid</strong>
            </p>
        </div>

    </div>

    <div class="table-responsive">

        <table class="table table-bordered align-middle">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

            <?php
            $number = 1;

            while ($item = $items->fetch_assoc()):
            ?>

                <tr>
                    <td><?php echo $number++; ?></td>
                    <td><?php echo clean($item["product_name"]); ?></td>
                    <td><?php echo clean($item["category"]); ?></td>
                    <td><?php echo (int)$item["quantity"]; ?></td>
                    <td>₹<?php echo number_format((float)$item["unit_price"], 2); ?></td>
                    <td>₹<?php echo number_format((float)$item["subtotal"], 2); ?></td>
                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    </div>

    <div class="total-box">

        <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span>
            <strong>₹<?php echo number_format((float)$bill["subtotal"], 2); ?></strong>
        </div>

        <div class="d-flex justify-content-between mb-2">
            <span>Discount</span>
            <strong>₹<?php echo number_format((float)$bill["discount_amount"], 2); ?></strong>
        </div>

        <div class="d-flex justify-content-between mb-2">
            <span>Tax</span>
            <strong>₹<?php echo number_format((float)$bill["tax_amount"], 2); ?></strong>
        </div>

        <hr>

        <div class="d-flex justify-content-between grand-total">
            <span>Total</span>
            <span>₹<?php echo number_format((float)$bill["total_amount"], 2); ?></span>
        </div>

    </div>

    <div class="text-center mt-5">
        <p class="text-muted">Thank you for shopping with Sunset Luxe!</p>

        <div class="no-print">
            <button onclick="window.print()" class="print-btn">
                Print Invoice
            </button>

            <a href="bills.php" class="btn btn-outline-secondary ms-2">
                Back to Transactions
            </a>
        </div>
    </div>

</div>

</body>
</html>

<?php
$itemStmt->close();
$conn->close();
?>
