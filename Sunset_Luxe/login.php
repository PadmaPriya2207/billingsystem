
<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {

        $stmt = $conn->prepare(
            "SELECT admin_id, username, password_hash
             FROM admins
             WHERE username = ?
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($admin = $result->fetch_assoc()) {

                if (password_verify($password, $admin['password_hash'])) {

                    session_regenerate_id(true);

                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['username'] = $admin['username'];

                    header("Location: dashboard.php");
                    exit;

                } else {
                    $error = 'Invalid username or password.';
                }

            } else {
                $error = 'Invalid username or password.';
            }

            $stmt->close();

        } else {
            $error = 'Unable to process login. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Sunset Luxe</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    min-height: 100vh;
    background: #f8f3ec;
    display: flex;
    justify-content: center;
    align-items: center;
}

.login-container {
    display: flex;
    width: 850px;
    max-width: 95%;
    min-height: 520px;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 10px 35px rgba(0,0,0,0.12);
}

.login-image {
    width: 45%;
    background:
        linear-gradient(rgba(0,0,0,0.25), rgba(0,0,0,0.25)),
        url('images/login-hero.jpg') center/cover no-repeat;
}

.login-section {
    width: 55%;
    padding: 65px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

h1 {
    color: #76552f;
    font-size: 28px;
    margin-bottom: 12px;
}

.subtitle {
    color: #777;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 30px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #444;
    font-size: 14px;
    font-weight: 600;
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

.form-group {
    margin-bottom: 20px;
}

.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper input {
    padding-right: 50px;
}

.password-toggle {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 38px !important;
    height: 38px !important;
    padding: 0 !important;
    border: none !important;
    background: transparent !important;
    color: #76552f !important;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 5;
}

.password-toggle:hover {
    background: transparent !important;
}

button[type="submit"] {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 5px;
    background: #76552f;
    color: white;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

button[type="submit"]:hover {
    background: #5e4224;
}

.error {
    color: #c0392b;
    background: #fdecea;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 18px;
    font-size: 13px;
}

.footer-text {
    margin-top: 30px;
    text-align: center;
    color: #999;
    font-size: 11px;
}

@media (max-width: 650px) {
    .login-image {
        display: none;
    }

    .login-section {
        width: 100%;
        padding: 40px 25px;
    }
}
</style>
</head>

<body>

<div class="login-container">

    <div class="login-image"></div>

    <section class="login-section">

        <h1>Welcome back</h1>

        <p class="subtitle">
            Sign in to access your store dashboard,
            billing studio, and live inventory.
        </p>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        id="togglePassword"
                        class="password-toggle"
                        aria-label="Show password"
                    >👁</button>

                </div>

            </div>

            <button type="submit">Sign In</button>

        </form>

        <p class="footer-text">
            © 2026 SUNSET LUXE · Modern Retail Atelier
        </p>

    </section>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const password = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");

    togglePassword.addEventListener("click", function () {

        if (password.type === "password") {
            password.type = "text";
            togglePassword.textContent = "🙈";
            togglePassword.setAttribute("aria-label", "Hide password");
        } else {
            password.type = "password";
            togglePassword.textContent = "👁";
            togglePassword.setAttribute("aria-label", "Show password");
        }

    });

});
</script>

</body>
</html>
