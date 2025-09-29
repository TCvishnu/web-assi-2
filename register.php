<?php
require 'db.php';

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
        $errorMsg = "All fields are required.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");

        try {
            $stmt->execute([$name, $email, $passwordHash, 'student']);
            $successMsg = "Registration successful! You can now login";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errorMsg = "Email already exists!";
            } else {
                $errorMsg = "Error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>
<style>
    * { box-sizing: border-box; }

    body {
        font-family: Arial, sans-serif;
        background-color: #fff;
        color: #000;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .form-container {
        border: 1px solid #000;
        padding: 30px 25px;
        border-radius: 6px;
        max-width: 350px;
        width: 100%;
    }

    h2 { text-align: center; margin-bottom: 20px; }

    input[type="text"], input[type="email"], input[type="password"], button {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        font-size: 14px;
        border-radius: 4px;
    }

    input[type="text"], input[type="email"], input[type="password"] {
        border: 1px solid #000;
        background: #fff;
        color: #000;
    }

    input:focus { outline: 2px solid #000; }

    button {
        background: #000;
        color: #fff;
        border: none;
        font-size: 16px;
        cursor: pointer;
    }

    button:hover { background: #333; }

    .form-container p { text-align: center; font-size: 12px; margin-top: 15px; }
    .form-container a { color: blue; text-decoration: none; }
    .form-container a:hover { text-decoration: underline; }

    .alert {
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 4px;
        font-size: 14px;
    }

    .alert-success {
        color: green;

    }

    .alert-error {
        color: red;
    }

    .alert a { color: #fff; text-decoration: underline; }
</style>
</head>
<body>
<div class="form-container">
    <h2>Register</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Register</button>
    </form>
    <?php if($successMsg): ?>
        <div class="alert alert-success"><?= $successMsg ?></div>
    <?php elseif($errorMsg): ?>
        <div class="alert alert-error"><?= $errorMsg ?></div>
    <?php endif; ?>
    <p>Already have an account? <a href="login">Login</a></p>
</div>
</body>
</html>
