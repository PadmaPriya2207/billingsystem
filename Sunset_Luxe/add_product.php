<?php
require_once 'auth.php';
?>
<?php
require_once __DIR__ . '/db.php';

$pageTitle  = 'Product Creation Studio';
$activePage = 'add_product';

$categories = [
    'Fragrance',
    'Homeware',
    'Leather Goods',
    'Bath & Body',
    'Tableware',
    'Stationery'
];

$errors = [];
$successMessage = '';

$defaultForm = [
    'product_name'       => '',
    'category'           => 'Fragrance',
    'price'              => '',
    'quantity'           => '',
    'available_quantity' => '',
    'min_stock_level'    => '8',
    'description'        => '',
    'selected_image'     => 'images/amber-candle.jpg',
];

$form = $defaultForm;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? $default);
    }

    // PRODUCT VALIDATION

    if ($form['product_name'] === '') {
        $errors[] = 'Product name is required.';
    } elseif (strlen($form['product_name']) < 3) {
        $errors[] = 'Product name must be at least 3 characters.';
    }

    if (!in_array($form['category'], $categories, true)) {
        $errors[] = 'Please choose a valid category.';
    }

    if ($form['price'] === '' || !is_numeric($form['price']) || (float)$form['price'] <= 0) {
        $errors[] = 'Unit price must be a positive number.';
    }

    if ($form['quantity'] === '' || !ctype_digit($form['quantity'])) {
        $errors[] = 'Total quantity must be a non-negative whole number.';
    }

    if ($form['available_quantity'] === '' || !ctype_digit($form['available_quantity'])) {
        $errors[] = 'Available quantity must be a non-negative whole number.';
    } elseif (
        ctype_digit($form['quantity']) &&
        (int)$form['available_quantity'] > (int)$form['quantity']
    ) {
        $errors[] = 'Available quantity cannot exceed total quantity.';
    }

    if (
        $form['min_stock_level'] === '' ||
        !ctype_digit($form['min_stock_level']) ||
        (int)$form['min_stock_level'] < 1
    ) {
        $errors[] = 'Minimum stock threshold must be at least 1.';
    }

    if ($form['description'] === '') {
        $errors[] = 'Product description is required.';
    }

    // IMAGE VALIDATION

$sampleImages = [
    'images/amber-candle.jpg',
    'images/ceramic-vase.jpg',
    'images/reed-diffuser.jpg',
    'images/leather-tote.jpg'
];

$imagePath = $form['selected_image'];

if (!in_array($imagePath, $sampleImages, true)) {
    $errors[] = 'Please select a valid sample image.';
}

$uploadDir = __DIR__ . '/images/uploads/';

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png'
];

if (
    isset($_FILES['product_image']) &&
    $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
) {
    $file = $_FILES['product_image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed. Please try again.';
    } elseif ($file['size'] >= 2 * 1024 * 1024) {
        $errors[] = 'Image size must be under 2 MB.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($allowedTypes[$mime])) {
            $errors[] = 'Only JPG and PNG images are allowed.';
        }
    }
}

    // SAVE PRODUCT INTO DATABASE

    if (empty($errors)) {

    $checkStmt = $conn->prepare(
        "SELECT product_id FROM products
         WHERE LOWER(product_name) = LOWER(?)
         LIMIT 1"
    );

    if ($checkStmt) {
        $checkStmt->bind_param("s", $form['product_name']);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            $errors[] = 'This product name already exists.';
        }

        $checkStmt->close();
    } else {
        $errors[] = 'Unable to check duplicate product name.';
    }
        // Handle uploaded image
        if (empty($errors)) {
        if (
            isset($_FILES['product_image']) &&
            $_FILES['product_image']['error'] === UPLOAD_ERR_OK
        ) {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = $allowedTypes[$mime];

            $newFileName = uniqid('product_', true) . '.' . $extension;

            if (move_uploaded_file(
                $_FILES['product_image']['tmp_name'],
                $uploadDir . $newFileName
            )) {
                $imagePath = 'images/uploads/' . $newFileName;
            } else {
                $errors[] = 'Unable to save uploaded image.';
            }
        }

        if (empty($errors)) {

            $productName = $form['product_name'];
            $category = $form['category'];
            $price = (float)$form['price'];
            $quantity = (int)$form['quantity'];
            $availableQuantity = (int)$form['available_quantity'];
            $minStockLevel = (int)$form['min_stock_level'];
            $description = $form['description'];

            $stmt = $conn->prepare("
                INSERT INTO products
                (
                    product_name,
                    category,
                    price,
                    quantity,
                    available_quantity,
                    min_stock_level,
                    description,
                    image
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "ssdiiiss",
                    $productName,
                    $category,
                    $price,
                    $quantity,
                    $availableQuantity,
                    $minStockLevel,
                    $description,
                    $imagePath
                );

                if ($stmt->execute()) {
                    $successMessage = 'Product added successfully to the database!';

                    $form = $defaultForm;
                } else {
                    $errors[] = 'Database error: Unable to save product.';
                }

                $stmt->close();

            } else {
                $errors[] = 'Unable to prepare database query.';
            }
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

<?php if ($successMessage !== ''): ?>
    <div class="alert alert-success" role="status">
        <strong>
            <i class="fa-solid fa-circle-check"></i>
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </strong>
        <p style="margin:6px 0 0;">
            Your product has been saved in the Sunset Luxe database.
        </p>
        <a href="products.php">View Products</a>
    </div>
<?php endif; ?>

<form method="POST"
      action="add_product.php"
      enctype="multipart/form-data"
      class="grid split-7-5"
      novalidate>

    <div class="card">

        <h2 style="margin:0 0 18px;font-size:18px;">
            Product Details
        </h2>

        <div class="form-group">
            <label for="product_name">Product Name *</label>

            <input
                id="product_name"
                name="product_name"
                class="field-input"
                value="<?php echo htmlspecialchars($form['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                placeholder="e.g., Sunset Fig Botanical Candle"
                required
            >
        </div>

        <div class="grid grid-2">

            <div class="form-group">
                <label for="category">Category *</label>

                <select id="category" name="category" class="field-select">
                    <?php foreach ($categories as $cat): ?>
                        <option
                            value="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo $form['category'] === $cat ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="price">Unit Price (&#8377;) *</label>

                <input
                    id="price"
                    name="price"
                    type="number"
                    step="0.01"
                    min="0.01"
                    class="field-input tabular"
                    value="<?php echo htmlspecialchars($form['price'], ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="1850.00"
                    required
                >
            </div>

            <div class="form-group">
                <label for="quantity">Total Quantity *</label>

                <input
                    id="quantity"
                    name="quantity"
                    type="number"
                    min="0"
                    class="field-input tabular"
                    value="<?php echo htmlspecialchars($form['quantity'], ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="50"
                    required
                >
            </div>

            <div class="form-group">
                <label for="available_quantity">Available Quantity *</label>

                <input
                    id="available_quantity"
                    name="available_quantity"
                    type="number"
                    min="0"
                    class="field-input tabular"
                    value="<?php echo htmlspecialchars($form['available_quantity'], ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="50"
                    required
                >
            </div>

        </div>

        <div class="form-group">
            <label for="min_stock_level">Minimum Stock Threshold *</label>

            <input
                id="min_stock_level"
                name="min_stock_level"
                type="number"
                min="1"
                class="field-input tabular"
                value="<?php echo htmlspecialchars($form['min_stock_level'], ENT_QUOTES, 'UTF-8'); ?>"
                required
            >
        </div>

        <div class="form-group">
            <label for="description">Product Description *</label>

            <textarea
                id="description"
                name="description"
                rows="4"
                class="field-textarea"
                placeholder="Materials, fragrance notes, or dimensions..."
                required
            ><?php echo htmlspecialchars($form['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;">

            <button type="reset" class="btn btn-secondary">
                Reset
            </button>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                Save Product
            </button>

        </div>

    </div>

    <div class="card" style="align-self:start;">

        <h2 style="margin:0 0 14px;font-size:18px;">
            Product Photography
        </h2>

        <img
            id="imgPreview"
            src="<?php echo htmlspecialchars($form['selected_image'], ENT_QUOTES, 'UTF-8'); ?>"
            alt="Product Preview"
            style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:12px;border:1px solid #E8E1D7;display:block;"
        >

        <input
            type="hidden"
            name="selected_image"
            id="selectedImage"
            value="<?php echo htmlspecialchars($form['selected_image'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <div class="form-group mt-4" style="margin-bottom:8px;">
            <label for="pImgFile">Upload Image</label>

            <input
                type="file"
                id="pImgFile"
                name="product_image"
                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
            >
           <img
    id="imgPreview"
    src=""
    alt="Image Preview"
    style="display:none; width:150px; height:150px; object-fit:cover; margin-top:10px; border-radius:8px;"
>
        </div>

        <div style="font-size:12px;color:#665D58;margin:10px 0 8px;">
            Or pick a studio sample:
        </div>

        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;">

            <?php foreach ([
                'images/amber-candle.jpg',
                'images/ceramic-vase.jpg',
                'images/reed-diffuser.jpg',
                'images/leather-tote.jpg'
            ] as $sample): ?>

                <img
                    src="<?php echo htmlspecialchars($sample, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="Sample"
                    class="preset-img"
                    style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid <?php echo $form['selected_image'] === $sample ? '#C94A32' : 'transparent'; ?>;"
                >

            <?php endforeach; ?>

        </div>

    </div>

</form>

<?php include __DIR__ . '/footer.php'; ?>

<script>

const preview = document.getElementById('imgPreview');
const hiddenImg = document.getElementById('selectedImage');

document.querySelectorAll('.preset-img').forEach(function(img) {

    img.onclick = function() {

        document.querySelectorAll('.preset-img').forEach(function(x) {
            x.style.borderColor = 'transparent';
        });

        img.style.borderColor = '#C94A32';

        preview.src = img.getAttribute('src');

        hiddenImg.value = img.getAttribute('src');

        document.getElementById('pImgFile').value = '';
    };

});

document.getElementById('pImgFile').onchange = function() {

    const file = this.files && this.files[0];

    if (!file) return;

    const reader = new FileReader();

    reader.onload = function(ev) {
        preview.src = ev.target.result;
    };

    reader.readAsDataURL(file);

};

document.getElementById('quantity').oninput = function() {

    const avail = document.getElementById('available_quantity');

    if (!avail.value) {
        avail.value = this.value;
    }

};

</script>
