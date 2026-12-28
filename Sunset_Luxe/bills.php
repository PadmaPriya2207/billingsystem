<?php
require_once 'auth.php';
?>
<?php
$pageTitle = 'Transaction Centre';
$activePage = 'bills';

require_once __DIR__ . '/db.php';

$bills = [];
$errors = [];

$search = trim($_GET['search'] ?? '');
$dateFilter = $_GET['date'] ?? 'all';
$payFilter = $_GET['payment'] ?? 'All';

$allowedPayments = ['All', 'UPI', 'Card', 'Cash'];
$allowedDates = ['all', 'today', '7d', '30d'];

if (!in_array($payFilter, $allowedPayments, true)) {
    $payFilter = 'All';
}

if (!in_array($dateFilter, $allowedDates, true)) {
    $dateFilter = 'all';
}

// Build database query
$sql = "
    SELECT
        bill_id,
        customer_name,
        customer_phone,
        bill_date,
        subtotal,
        discount_amount,
        tax_amount,
        total_amount,
        payment_method,
        created_at
    FROM bills
    WHERE 1=1
";

$params = [];
$types = "";

// Search filter
if ($search !== '') {
    $sql .= "
        AND (
            CAST(bill_id AS CHAR) LIKE ?
            OR customer_name LIKE ?
            OR customer_phone LIKE ?
        )
    ";

    $searchValue = "%" . $search . "%";

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= "sss";
}

// Date filter
if ($dateFilter === 'today') {
    $sql .= " AND bill_date = ?";
    $params[] = date('Y-m-d');
    $types .= "s";

} elseif ($dateFilter === '7d') {
    $sql .= " AND bill_date >= ?";
    $params[] = date('Y-m-d', strtotime('-7 days'));
    $types .= "s";

} elseif ($dateFilter === '30d') {
    $sql .= " AND bill_date >= ?";
    $params[] = date('Y-m-d', strtotime('-30 days'));
    $types .= "s";
}

// Payment filter
if ($payFilter !== 'All') {
    $sql .= " AND payment_method = ?";
    $params[] = $payFilter;
    $types .= "s";
}

$sql .= " ORDER BY bill_id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bills[] = $row;
}

$stmt->close();

// Calculate statistics
$totalTransactions = count($bills);
$totalBilled = 0;

foreach ($bills as $bill) {
    $totalBilled += (float)$bill['total_amount'];
}

$averageInvoice = $totalTransactions > 0
    ? $totalBilled / $totalTransactions
    : 0;

include __DIR__ . '/header.php';
?>

<!-- Transaction Statistics -->
<section class="grid grid-3 mb-6" id="billStats">

    <div class="card">
        <div class="kpi-label">Filtered Transactions</div>
        <div class="kpi-value" style="margin-top:10px;">
            <?php echo $totalTransactions; ?>
        </div>
    </div>

    <div class="card">
        <div class="kpi-label">Total Billed Value</div>
        <div class="kpi-value" style="margin-top:10px;color:#C94A32;">
            ₹<?php echo number_format($totalBilled, 2); ?>
        </div>
    </div>

    <div class="card">
        <div class="kpi-label">Average Invoice Value</div>
        <div class="kpi-value" style="margin-top:10px;">
            ₹<?php echo number_format($averageInvoice, 2); ?>
        </div>
    </div>

</section>

<!-- Search and Filters -->
<form method="GET" action="bills.php"
      class="card mb-6"
      style="padding:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">

    <div class="search-wrap" style="max-width:340px;">
        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            type="search"
            name="search"
            class="search-input"
            placeholder="Search invoice ID, customer, phone..."
            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
        >
    </div>

    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">

        <select name="date" class="field-select"
                style="width:auto;background:#F9F6F1;"
                onchange="this.form.submit()">

            <option value="all" <?php echo $dateFilter === 'all' ? 'selected' : ''; ?>>
                All Dates
            </option>

            <option value="today" <?php echo $dateFilter === 'today' ? 'selected' : ''; ?>>
                Today
            </option>

            <option value="7d" <?php echo $dateFilter === '7d' ? 'selected' : ''; ?>>
                Last 7 Days
            </option>

            <option value="30d" <?php echo $dateFilter === '30d' ? 'selected' : ''; ?>>
                Last 30 Days
            </option>

        </select>

        <select name="payment" class="field-select"
                style="width:auto;background:#F9F6F1;"
                onchange="this.form.submit()">

            <?php foreach ($allowedPayments as $payment): ?>
                <option value="<?php echo $payment; ?>"
                    <?php echo $payFilter === $payment ? 'selected' : ''; ?>>
                    <?php echo $payment === 'All' ? 'All Payments' : $payment; ?>
                </option>
            <?php endforeach; ?>

        </select>

        <button type="submit" class="btn btn-primary btn-sm">
            Search
        </button>

        <a href="bills.php" class="btn btn-secondary btn-sm">
            Reset
        </a>

    </div>

</form>

<!-- Bills Table -->
<div class="card card-flush">

    <div class="table-scroll">

        <table>

            <thead>
                <tr>
                    <th>Bill ID</th>
                    <th>Customer</th>
                    <th>Bill Date</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="num">Total Amount</th>
                    <th class="num">Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($bills)): ?>

                    <tr>
                        <td colspan="7"
                            style="text-align:center;padding:40px;color:#665D58;">
                            No invoices match your filters.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($bills as $bill): ?>

                        <tr>

                            <td class="mono"
                                style="font-size:12px;font-weight:600;">

                                <?php echo 'INV-' . str_pad(
                                    (int)$bill['bill_id'],
                                    6,
                                    '0',
                                    STR_PAD_LEFT
                                ); ?>

                            </td>

                            <td>
                                <strong>
                                    <?php echo htmlspecialchars(
                                        $bill['customer_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </strong>

                                <div style="font-size:11px;color:#665D58;"
                                     class="tabular">

                                    <?php echo htmlspecialchars(
                                        $bill['customer_phone'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </div>
                            </td>

                            <td class="tabular" style="color:#665D58;">
                                <?php echo htmlspecialchars($bill['bill_date'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($bill['payment_method'], ENT_QUOTES, 'UTF-8'); ?>
                            </td>

                            <td style="color:#256343;font-weight:600;font-size:12px;">
                                Paid
                            </td>

                            <td class="num">
                                <strong>
                                    ₹<?php echo number_format(
                                        (float)$bill['total_amount'],
                                        2
                                    ); ?>
                                </strong>
                            </td>

                            <td class="num">
                                <a
                                    href="view_bill.php?id=<?php echo (int)$bill['bill_id']; ?>"
                                    class="btn btn-secondary btn-sm"
                                >
                                    <i class="fa-regular fa-eye"></i>
                                    Invoice
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include __DIR__ . '/footer.php'; ?>
