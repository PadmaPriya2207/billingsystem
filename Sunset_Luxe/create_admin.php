
<?php
require_once 'db.php';

$username = 'admin';
$password = 'CHANGE_THIS_TO_YOUR_OWN_PASSWORD';

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO admins (username, password_hash) VALUES (?, ?)"
);

$stmt->bind_param("ss", $username, $hashedPassword);

if ($stmt->execute()) {
    echo "Admin account created successfully!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
