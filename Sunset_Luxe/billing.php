<?php
require_once 'auth.php';
?>
<?php
$pageTitle  = 'Smart Billing Studio';
$activePage = 'billing';

require_once __DIR__ . '/db.php';

$errors = [];
$invoice = null;
$products = [];

$form = [
    'customer_name'  => '',
    'customer_phone' => '',
    'bill_date'      => date('Y-m-d'),
    'product_id'     => '',
    'quantity'       => '1',
    'discount'       => '0',
    'tax'            => '12',
    'payment_method' => 'UPI'
];

// Load products from MySQL
$productResult = $conn->query("
    SELECT product_id, product_name, category, price,
           available_quantity, image
    FROM products
    ORDER BY product_id DESC
");

if ($productResult) {
    while ($row = $productResult->fetch_assoc()) {
        $products[] = $row;
    }
}

// Select the first available product by default
if (!empty($products)) {
    foreach ($products as $product) {
        if ((int)$product['available_quantity'] > 0) {
            $form['product_id'] = (string)$product['product_id'];
            break;
        }
    }

    if ($form['product_id'] === '') {
        $form['product_id'] = (string)$products[0]['product_id'];
    }
}

// Process billing form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach (['customer_name', 'customer_phone', 'bill_date',
              'product_id', 'quantity', 'discount', 'tax',
              'payment_method'] as $key) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    // Customer validation
    if ($form['customer_name'] === '') {
        $errors[] = 'Customer name is required.';
    } elseif (strlen($form['customer_name']) < 2) {
        $errors[] = 'Customer name must be at least 2 characters.';
    }

    $digits = preg_replace('/\D/', '', $form['customer_phone']);

    if (strlen($digits) < 10 || strlen($digits) > 13) {
        $errors[] = 'Please enter a valid phone number.';
    }

    // Date validation
    $dateObj = DateTime::createFromFormat('Y-m-d', $form['bill_date']);

    if (!$dateObj || $dateObj->format('Y-m-d') !== $form['bill_date']) {
        $errors[] = 'Please enter a valid billing date.';
    }

    // Product validation
    $productId = filter_var($form['product_id'], FILTER_VALIDATE_INT);

    if (!$productId || $productId <= 0) {
        $errors[] = 'Please select a valid product.';
    }

    // Quantity validation
    if (
        $form['quantity'] === '' ||
        !ctype_digit($form['quantity']) ||
        (int)$form['quantity'] <= 0
    ) {
        $errors[] = 'Quantity must be a positive whole number.';
    }

    // Discount validation
    if (
        $form['discount'] === '' ||
        !is_numeric($form['discount']) ||
        (float)$form['discount'] < 0 ||
        (float)$form['discount'] > 100
    ) {
        $errors[] = 'Discount must be between 0 and 100.';
    }

    // Tax validation
    if (!in_array($form['tax'], ['0', '5', '12', '18'], true)) {
        $errors[] = 'Please choose a valid GST percentage.';
    }

    // Payment validation
    if (!in_array($form['payment_method'], ['UPI', 'Card', 'Cash'], true)) {
        $errors[] = 'Please choose a valid payment method.';
    }

    // Save bill when validation succeeds
    if (empty($errors)) {

        $qty = (int)$form['quantity'];
        $discountPct = (float)$form['discount'];
        $taxPct = (float)$form['tax'];

        try {
            $conn->begin_transaction();

            // Lock selected product while billing
            $stmt = $conn->prepare("
                SELECT product_id, product_name, price, available_quantity
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $productId);
            $stmt->execute();

            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$product) {
                throw new Exception('Selected product was not found.');
            }

            if ((int)$product['available_quantity'] < $qty) {
                throw new Exception(
                    'Insufficient stock. Available quantity: ' .
                    (int)$product['available_quantity']
                );
            }

            // Always use the actual database price
            $unitPrice = (float)$product['price'];

            $subtotal = round($qty * $unitPrice, 2);
            $discountAmount = round($subtotal * $discountPct / 100, 2);
            $taxAmount = round(
                ($subtotal - $discountAmount) * $taxPct / 100,
                2
            );

            $grandTotal = round(
                $subtotal - $discountAmount + $taxAmount,
                2
            );

            // Insert bill into bills table
            $stmt = $conn->prepare("
                INSERT INTO bills
                (
                    customer_name,
                    customer_phone,
                    bill_date,
                    subtotal,
                    discount_amount,
                    tax_amount,
                    total_amount,
                    payment_method
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssdddds",
                $form['customer_name'],
                $form['customer_phone'],
                $form['bill_date'],
                $subtotal,
                $discountAmount,
                $taxAmount,
                $grandTotal,
                $form['payment_method']
            );

            $stmt->execute();
            $billId = $conn->insert_id;
            $stmt->close();

            // Insert product details into bill_items table
            $itemSubtotal = $subtotal;

            $stmt = $conn->prepare("
                INSERT INTO bill_items
                (bill_id, product_id, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iiidd",
                $billId,
                $productId,
                $qty,
                $unitPrice,
                $itemSubtotal
            );

            $stmt->execute();
            $stmt->close();

            // Reduce available stock
            $stmt = $conn->prepare("
                UPDATE products
                SET available_quantity = available_quantity - ?
                WHERE product_id = ?
                  AND available_quantity >= ?
            ");

            $stmt->bind_param("iii", $qty, $productId, $qty);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception('Could not update product stock.');
            }

            $stmt->close();

            // Complete all database changes
            $conn->commit();

            $invoice = [
                'bill_id'        => 'INV-' . str_pad($billId, 6, '0', STR_PAD_LEFT),
                'customer_name'  => $form['customer_name'],
                'customer_phone' => $form['customer_phone'],
                'bill_date'      => $form['bill_date'],
                'product_name'   => $product['product_name'],
                'quantity'       => $qty,
                'unit_price'     => $unitPrice,
                'discount_pct'   => $discountPct,
                'discount_amt'   => $discountAmount,
                'tax_pct'        => $taxPct,
                'tax_amt'        => $taxAmount,
                'subtotal'       => $subtotal,
                'grand_total'    => $grandTotal,
                'payment_method' => $form['payment_method']
            ];

            // Refresh product list after stock update
            $productResult = $conn->query("
                SELECT product_id, product_name, category, price,
                       available_quantity, image
                FROM products
                ORDER BY product_id DESC
            ");

            $products = [];

            while ($row = $productResult->fetch_assoc()) {
                $products[] = $row;
            }

        } catch (Throwable $e) {

            $conn->rollback();
            $errors[] = $e->getMessage();
        }
    }
}

include __DIR__ . '/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <strong>Please fix the following errors:</strong>
        <ul style="margin:6px 0 0 18px;padding:0;">
            <?php foreach ($errors as $err): ?>
                <li>
                    <?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="billing.php" class="grid split-7-5" novalidate>

    <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Customer Information -->
        <div class="card">
            <h2 style="margin:0 0 16px;font-size:18px;">
                Customer Information
            </h2>

            <div class="grid grid-3">

                <div class="form-group" style="margin:0;">
                    <label for="customer_name">Customer Name *</label>
                    <input
                        id="customer_name"
                        name="customer_name"
                        class="field-input"
                        value="<?php echo htmlspecialchars($form['customer_name'], ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Riya Sharma"
                        required
                    >
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="customer_phone">Phone Number *</label>
                    <input
                        id="customer_phone"
                        name="customer_phone"
                        type="tel"
                        class="field-input tabular"
                        value="<?php echo htmlspecialchars($form['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="98400 12345"
                        required
                    >
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="bill_date">Bill Date *</label>
                    <input
                        id="bill_date"
                        name="bill_date"
                        type="date"
                        class="field-input tabular"
                        value="<?php echo htmlspecialchars($form['bill_date'], ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >
                </div>

            </div>
        </div>

        <!-- Product Selection -->
        <div class="card">

            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <h2 style="margin:0;font-size:18px;">Select Product</h2>
                <span style="font-size:12px;color:#665D58;">
                    Click any product to fill the invoice
                </span>
            </div>

            <div class="pos-grid" id="posGrid">

                <?php if (empty($products)): ?>

                    <p>No products available. Please add a product first.</p>

                <?php else: ?>

                    <?php foreach ($products as $product): ?>

                        <?php
                        $outOfStock = (int)$product['available_quantity'] <= 0;
                        $image = $product['image'] ?? '';
                        ?>

                        <button
                            type="button"
                            class="pos-item"
                            data-id="<?php echo (int)$product['product_id']; ?>"
                            data-name="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-price="<?php echo htmlspecialchars((string)$product['price'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo $outOfStock ? 'disabled' : ''; ?>
                        >

                            <?php if ($image !== ''): ?>
                                <img
                                    class="thumb-md"
                                    src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                >
                            <?php endif; ?>

                            <div style="min-width:0;flex:1;">

                                <div style="font-size:13px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?php echo htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>

                                <div style="font-size:12px;color:#665D58;">
                                    <?php
                                    echo $outOfStock
                                        ? 'Out of stock'
                                        : (int)$product['available_quantity'] . ' in stock';
                                    ?>
                                </div>

                                <div class="tabular" style="font-size:13px;font-weight:700;">
                                    ₹<?php echo number_format((float)$product['price'], 2); ?>
                                </div>

                            </div>

                        </button>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="grid grid-3 mt-4">

                <input
                    type="hidden"
                    name="product_id"
                    id="product_id"
                    value="<?php echo htmlspecialchars($form['product_id'], ENT_QUOTES, 'UTF-8'); ?>"
                >

                <div class="form-group" style="margin:0;">
                    <label for="product_name">Selected Product *</label>
                    <input
                        id="product_name"
                        class="field-input"
                        value=""
                        readonly
                        placeholder="Click a product above"
                        required
                    >
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="quantity">Quantity *</label>
                    <input
                        id="quantity"
                        name="quantity"
                        type="number"
                        min="1"
                        class="field-input tabular"
                        value="<?php echo htmlspecialchars($form['quantity'], ENT_QUOTES, 'UTF-8'); ?>"
                        required
                    >
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="unit_price">Unit Price (₹)</label>
                    <input
                        id="unit_price"
                        type="number"
                        class="field-input tabular"
                        value=""
                        readonly
                    >
                </div>

            </div>
        </div>

    </div>

    <!-- Invoice Preview -->
    <div class="card card-flush" style="align-self:start;position:sticky;top:92px;">

        <div class="card-head">
            <div>
                <h2 class="card-title">Invoice Preview</h2>
                <p class="card-sub">
                    <?php
                    echo $invoice
                        ? htmlspecialchars($invoice['bill_id'], ENT_QUOTES, 'UTF-8') .
                          ' · Issued ' .
                          htmlspecialchars($invoice['bill_date'], ENT_QUOTES, 'UTF-8')
                        : 'Real-time calculation';
                    ?>
                </p>
            </div>

            <span class="mono" style="font-size:12px;color:#665D58;">
                <?php echo $invoice ? 'Saved' : 'Draft'; ?>
            </span>
        </div>

        <?php if ($invoice !== null): ?>

            <div id="invoicePrintArea" style="padding:20px 24px;">

                <div class="alert alert-success" style="margin-bottom:14px;">
                    Bill saved successfully in the database!
                </div>

                <p style="margin:4px 0;font-size:14px;">
                    <strong>Customer:</strong>
                    <?php echo htmlspecialchars($invoice['customer_name'], ENT_QUOTES, 'UTF-8'); ?>
                    (<?php echo htmlspecialchars($invoice['customer_phone'], ENT_QUOTES, 'UTF-8'); ?>)
                </p>

                <p style="margin:4px 0;font-size:13px;color:#665D58;">
                    <strong>Date:</strong>
                    <?php echo htmlspecialchars($invoice['bill_date'], ENT_QUOTES, 'UTF-8'); ?>
                    ·
                    <strong>Payment:</strong>
                    <?php echo htmlspecialchars($invoice['payment_method'], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <hr style="border:none;border-top:1px solid #EAE3DA;margin:14px 0;">

                <p style="margin:4px 0;font-size:14px;">
                    <strong>
                        <?php echo htmlspecialchars($invoice['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </strong>
                    × <?php echo (int)$invoice['quantity']; ?>
                </p>

                <div style="font-size:14px;margin-top:12px;">

                    <div style="display:flex;justify-content:space-between;padding:3px 0;">
                        <span style="color:#665D58;">Subtotal</span>
                        <span class="tabular">₹<?php echo number_format($invoice['subtotal'], 2); ?></span>
                    </div>

                    <div style="display:flex;justify-content:space-between;padding:3px 0;">
                        <span style="color:#665D58;">
                            Discount (<?php echo $invoice['discount_pct']; ?>%)
                        </span>
                        <span class="tabular">
                            - ₹<?php echo number_format($invoice['discount_amt'], 2); ?>
                        </span>
                    </div>

                    <div style="display:flex;justify-content:space-between;padding:3px 0;">
                        <span style="color:#665D58;">
                            GST (<?php echo $invoice['tax_pct']; ?>%)
                        </span>
                        <span class="tabular">
                            ₹<?php echo number_format($invoice['tax_amt'], 2); ?>
                        </span>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:baseline;padding-top:10px;margin-top:8px;border-top:2px solid #302B29;">
                        <strong>Grand Total</strong>
                        <strong class="display tabular" style="font-size:24px;color:#C94A32;">
                            ₹<?php echo number_format($invoice['grand_total'], 2); ?>
                        </strong>
                    </div>

                </div>

                <button
                    type="button"
                    onclick="window.print()"
                    class="btn btn-secondary no-print"
                    style="width:100%;margin-top:16px;"
                >
                    <i class="fa-solid fa-print"></i> Print Invoice
                </button>

            </div>

        <?php endif; ?>

        <!-- Bill Calculation -->
        <div style="padding:20px 24px;background:#FCFBF9;border-top:1px solid #F0EAE1;">

            <div class="grid grid-2" style="margin-bottom:14px;">

                <div class="form-group" style="margin:0;">
                    <label for="discount">Discount (%)</label>
                    <input
                        id="discount"
                        name="discount"
                        type="number"
                        min="0"
                        max="100"
                        value="<?php echo htmlspecialchars($form['discount'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="field-input tabular"
                        style="background:#fff;height:36px;"
                    >
                </div>

                <div class="form-group" style="margin:0;">
                    <label for="tax">GST / Tax (%)</label>
                    <select
                        id="tax"
                        name="tax"
                        class="field-select tabular"
                        style="background:#fff;height:36px;"
                    >
                        <?php foreach ([0, 5, 12, 18] as $t): ?>
                            <option
                                value="<?php echo $t; ?>"
                                <?php echo (int)$form['tax'] === $t ? 'selected' : ''; ?>
                            >
                                <?php echo $t; ?>% GST
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label for="payment_method">Payment Method</label>
                <select
                    id="payment_method"
                    name="payment_method"
                    class="field-select"
                    style="background:#fff;height:38px;"
                >
                    <?php foreach (['UPI', 'Card', 'Cash'] as $pm): ?>
                        <option
                            value="<?php echo $pm; ?>"
                            <?php echo $form['payment_method'] === $pm ? 'selected' : ''; ?>
                        >
                            <?php echo $pm; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="font-size:14px;border-top:1px solid #EAE3DA;padding-top:12px;">

                <div style="display:flex;justify-content:space-between;padding:4px 0;">
                    <span style="color:#665D58;">Subtotal</span>
                    <span class="tabular" id="sumSub">₹0.00</span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:4px 0;">
                    <span style="color:#665D58;">Discount</span>
                    <span class="tabular" id="sumDisc">- ₹0.00</span>
                </div>

                <div style="display:flex;justify-content:space-between;padding:4px 0;">
                    <span style="color:#665D58;">GST / Tax</span>
                    <span class="tabular" id="sumTax">₹0.00</span>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:baseline;padding-top:10px;margin-top:8px;border-top:2px solid #302B29;">
                    <strong>Estimated Total</strong>
                    <strong class="display tabular" style="font-size:24px;color:#C94A32;" id="sumGrand">
                        ₹0.00
                    </strong>
                </div>

            </div>

            <button
                type="submit"
                class="btn btn-primary"
                style="width:100%;height:46px;margin-top:16px;"
                <?php echo empty($products) ? 'disabled' : ''; ?>
            >
                Generate Bill &amp; Invoice
            </button>

        </div>

    </div>

</form>

<?php include __DIR__ . '/footer.php'; ?>

<script>
    const posGrid = document.getElementById('posGrid');

    // Fill selected product details when clicking a product
    posGrid.querySelectorAll('.pos-item').forEach(function (btn) {

        btn.addEventListener('click', function () {

            document.getElementById('product_id').value = btn.dataset.id;
            document.getElementById('product_name').value = btn.dataset.name;
            document.getElementById('unit_price').value = btn.dataset.price;

            calculateBill();
        });

    });

    // Restore selected product after a validation error
    const selectedId = document.getElementById('product_id').value;

    if (selectedId) {
        const selectedButton = posGrid.querySelector(
            '.pos-item[data-id="' + selectedId + '"]'
        );

        if (selectedButton) {
            document.getElementById('product_name').value = selectedButton.dataset.name;
            document.getElementById('unit_price').value = selectedButton.dataset.price;
        }
    }

    function money(value) {
        return '₹' + Number(value).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function calculateBill() {

        const qty = Math.max(
            0,
            Number(document.getElementById('quantity').value) || 0
        );

        const price = Math.max(
            0,
            Number(document.getElementById('unit_price').value) || 0
        );

        const discountPct = Math.min(
            100,
            Math.max(0, Number(document.getElementById('discount').value) || 0)
        );

        const taxPct = Math.max(
            0,
            Number(document.getElementById('tax').value) || 0
        );

        const subtotal = qty * price;
        const discount = subtotal * discountPct / 100;
        const tax = (subtotal - discount) * taxPct / 100;
        const grandTotal = subtotal - discount + tax;

        document.getElementById('sumSub').textContent = money(subtotal);
        document.getElementById('sumDisc').textContent = '- ' + money(discount);
        document.getElementById('sumTax').textContent = money(tax);
        document.getElementById('sumGrand').textContent = money(grandTotal);
    }

    ['quantity', 'discount', 'tax'].forEach(function (id) {

        document.getElementById(id).addEventListener('input', calculateBill);
        document.getElementById(id).addEventListener('change', calculateBill);

    });

    calculateBill();
</script>
