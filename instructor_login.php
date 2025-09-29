<?php
session_start();
require 'db.php';

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'instructor'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        header("Location: ins-dashboard");
        exit;
    } else {
        $errorMsg = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Instructor Login</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: Arial, sans-serif;
        background: #f4f4f4;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }
    .login-card {
        background: #fff;
        padding: 40px 30px;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        width: 350px;
        text-align: center;
    }
    .login-card h2 {
        margin-bottom: 25px;
        color: #000;
    }
    .login-card input[type="email"],
    .login-card input[type="password"] {
        width: 100%;
        padding: 12px;
        margin-bottom: 20px;
        border: 1px solid #000;
        border-radius: 4px;
        font-size: 14px;
    }
    .login-card input:focus {
        outline: 2px solid #000;
    }
    .login-card button {
        width: 100%;
        padding: 12px;
        background: #000;
        color: #fff;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
        transition: background 0.3s ease;
    }
    .login-card button:hover {
        background: #333;
    }
    .login-card .error {
        color: red;
        font-size: 14px;
        margin-bottom: 15px;
    }
    .login-card p {
        margin-top: 15px;
        font-size: 13px;
    }
    .login-card a {
        color: blue;
        text-decoration: none;
    }
    .login-card a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>

<div class="login-card">
    <h2>Instructor Login</h2>
    <?php if (!empty($errorMsg)): ?>
        <div class="error"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="register.php">Register</a></p>
</div>

</body>
</html>
