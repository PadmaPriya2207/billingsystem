
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/db.php";

$pageTitle = "Category Management";
$activePage = "categories";

$successMessage = "";
$errorMessage = "";

// Add Category
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $categoryName = trim($_POST["category_name"] ?? "");

    if ($categoryName === "") {
        $errorMessage = "Please enter a category name.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO categories (category_name) VALUES (?)"
        );

        $stmt->bind_param("s", $categoryName);

        if ($stmt->execute()) {
            header("Location: categories.php?added=1");
            exit;
        } else {
            if ($conn->errno === 1062) {
                $errorMessage = "Category already exists.";
            } else {
                $errorMessage = "Unable to add category.";
            }
        }

        $stmt->close();
    }
}

if (isset($_GET["added"])) {
    $successMessage = "Category added successfully!";
}

// Fetch categories
$result = $conn->query("
    SELECT 
        category_id,
        category_name,
        (
            SELECT COUNT(*)
            FROM products
            WHERE TRIM(category) = TRIM(categories.category_name)
        ) AS total_products
    FROM categories
    ORDER BY category_name ASC
");

include __DIR__ . "/header.php";
?>

<div class="container-fluid py-4">

    <h2 class="mb-4">Category Management</h2>

    <?php if ($successMessage): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <!-- Add Category -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-3">Add New Category</h5>

            <form method="POST">
                <div class="row g-3">

                    <div class="col-md-8">
                        <input
                            type="text"
                            name="category_name"
                            class="form-control"
                            placeholder="Enter category name"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i>
                            Add Category
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <!-- Category List -->
    <div class="card shadow-sm">
        <div class="card-body">

            <h5 class="mb-3">Product Categories</h5>

            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Total Products</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $count = 1;

                    if ($result && $result->num_rows > 0):
                        while ($row = $result->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $count++ ?></td>
                            <td>
                                <?= htmlspecialchars($row["category_name"]) ?>
                            </td>
                            <td>
                                <?= (int)$row["total_products"] ?>
                            </td>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="3" class="text-center">
                                No categories found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>
    </div>

</div>

<?php include __DIR__ . "/footer.php"; ?>
