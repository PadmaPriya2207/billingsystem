
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";

$result = $conn->query("
    SELECT product_id, product_name, category, price,
           available_quantity
    FROM products
    WHERE status = 'inactive'
    ORDER BY product_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Archived Products - LedgerPro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <h2 class="mb-4">Archived Products</h2>

    <a href="products.php" class="btn btn-secondary mb-3">
        Back to Products
    </a>

    <div class="card p-3">

        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available Qty</th>
<th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($product = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= (int)$product['product_id'] ?></td>
                    <td><?= htmlspecialchars($product['product_name']) ?></td>
                    <td><?= htmlspecialchars($product['category']) ?></td>
                    <td>₹<?= number_format((float)$product['price'], 2) ?></td>
                    <td><?= (int)$product['available_quantity'] ?></td>

<td>
    <form method="POST" action="restore_product.php"
          onsubmit="return confirm('Restore this product?');">

        <input type="hidden" name="product_id"
               value="<?= (int)$product['product_id'] ?>">

        <button type="submit" class="btn btn-success btn-sm">
            <i class="bi bi-arrow-counterclockwise"></i>
            Restore
        </button>
    </form>
</td>

                </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                   <td colspan="6" class="text-center">
                        No archived products found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

    </div>

</div>

</body>
</html>
