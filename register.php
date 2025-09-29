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
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #6B73FF, #000DFF);
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    .form-container {
        background: #fff;
        padding: 40px 30px;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        width: 100%;
        max-width: 400px;
        text-align: center;
    }

    h2 {
        margin-bottom: 25px;
        font-weight: 600;
        color: #333;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding: 12px 15px;
        margin-bottom: 20px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
        transition: 0.3s;
    }

    input[type="text"]:focus,
    input[type="email"]:focus,
    input[type="password"]:focus {
        border-color: #6B73FF;
        box-shadow: 0 0 5px rgba(107,115,255,0.5);
        outline: none;
    }

    button {
        width: 100%;
        padding: 12px;
        background: #6B73FF;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        color: #fff;
        cursor: pointer;
        transition: 0.3s;
    }

    button:hover {
        background: #5a62e0;
    }

    .form-container p {
        margin-top: 20px;
        font-size: 13px;
        color: #555;
    }

    .form-container a {
        color: #6B73FF;
        text-decoration: none;
        font-weight: 500;
    }

    .form-container a:hover {
        text-decoration: underline;
    }

    .alert {
        padding: 12px;
        margin-bottom: 15px;
        border-radius: 6px;
        font-size: 14px;
    }

    .alert-success {
        background: #e6f7e6;
        color: #2d8a2d;
    }

    .alert-error {
        background: #fde2e2;
        color: #c0392b;
    }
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
