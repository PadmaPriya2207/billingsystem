
<?php
session_start();

require_once "config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if (empty($email) || empty($password)) {
    header("Location: index.php?error=empty");
    exit;
}

$stmt = $conn->prepare(
    "SELECT admin_id, username, email, password
     FROM admins
     WHERE email = ?"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();
$admin = $result->fetch_assoc();

$stmt->close();

if ($admin && password_verify($password, $admin["password"])) {

    session_regenerate_id(true);

    $_SESSION["admin_id"] = $admin["admin_id"];
    $_SESSION["admin_username"] = $admin["username"];

    header("Location: dashboard.php");
    exit;

} else {
    header("Location: index.php?error=invalid");
    exit;
}

$conn->close();
?>
