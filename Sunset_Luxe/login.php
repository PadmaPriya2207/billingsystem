
<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: products.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT admin_id, username, password_hash FROM admins WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($admin = $result->fetch_assoc()) {
        if (password_verify($password, $admin["password_hash"])) {
            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["admin_id"];
            $_SESSION["username"] = $admin["username"];

            $stmt->close();
            header("Location: products.php");
            exit;
        }
    }

    $error = "Invalid username or password.";
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — SUNSET LUXE</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background: #f7f1e9;
    color: #302b29;
}

.login-split {
    display: flex;
    min-height: 100vh;
}

.login-hero {
    width: 55%;
    min-height: 100vh;
    position: relative;
    background:
        linear-gradient(90deg, rgba(35,24,15,.45), rgba(35,24,15,.08)),
        url('images/login-hero.jpg') center/cover no-repeat;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 55px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 22px;
    letter-spacing: 3px;
    margin: 0;
}

.brand p {
    font-size: 12px;
    margin: 5px 0;
    color: #f8e7d8;
}

.hero-content {
    max-width: 480px;
    margin-bottom: 45px;
}

.hero-content .tag {
    color: #ffc29b;
    font-weight: 700;
    font-size: 13px;
}

.hero-content h1 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 43px;
    line-height: 1.2;
    color: #ffffff;
}

.hero-content p {
    color: #fff1e6;
    line-height: 1.8;
    font-size: 15px;
}

.login-panel {
    width: 45%;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 35px;
    background: #faf7f2;
}

.login-box {
    width: 100%;
    max-width: 390px;
}

.login-box h2 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 30px;
    margin-bottom: 10px;
    color: #76552f;
}

.subtitle {
    color: #766b61;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 30px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dfd3c5;
    border-radius: 6px;
    background: white;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #a77b49;
    box-shadow: 0 0 0 3px #a77b4920;
}

button {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 5px;
    background: #76552f;
    color: white;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: background .2s;
}

button:hover {
    background: #5e4224;
}

.error {
    background: #fff0ed;
    color: #b42318;
    padding: 12px;
    border-radius: 5px;
    font-size: 13px;
    margin-bottom: 20px;
}

.footer-text {
    margin-top: 28px;
    font-size: 12px;
    color: #8b7d70;
    text-align: center;
}

@media (max-width: 800px) {
    .login-split {
        flex-direction: column;
    }

    .login-hero {
        width: 100%;
        min-height: 320px;
        padding: 30px;
    }

    .hero-content {
        margin: 65px 0 10px;
    }

    .hero-content h1 {
        font-size: 30px;
    }

    .login-panel {
        width: 100%;
        padding: 45px 25px;
    }
}
</style>
</head>

<body>

<div class="login-split">

    <section class="login-hero">

        <div class="brand">
            <div>
                <h2>SUNSET LUXE</h2>
                <p>Modern Retail Atelier</p>
            </div>
        </div>

        <div class="hero-content">
            <p class="tag">SMART BILLING & INVENTORY</p>

            <h1>Retail operations, composed with quiet clarity.</h1>

            <p>
                Manage curated stock, issue GST-ready invoices
                in seconds, and monitor revenue performance
                from one beautiful workspace.
            </p>
        </div>

    </section>

    <section class="login-panel">

        <div class="login-box">

            <h2>Welcome back</h2>

            <p class="subtitle">
                Sign in to access your store dashboard,
                billing studio, and live inventory.
            </p>

            <?php if ($error !== ''): ?>
                <div class="error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        autocomplete="username"
                        required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required>
                </div>

                <button type="submit">Sign In</button>

            </form>

            <p class="footer-text">
                © 2026 SUNSET LUXE · Modern Retail Atelier
            </p>

        </div>

    </section>

</div>

</body>
</html>
