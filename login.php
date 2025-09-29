<?php
session_start();
require 'db.php';

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        header("Location: dashboard");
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
<title>Login</title>
<style>

    * {
        box-sizing: border-box;
    }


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


    h2 {
        text-align: center;
        margin-bottom: 20px;
    }


    input[type="email"],
    input[type="password"],
    button {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        font-size: 14px;
        border-radius: 4px;
    }


    input[type="email"],
    input[type="password"] {
        border: 1px solid #000;
        background: #fff;
        color: #000;
    }

    input:focus {
        outline: 2px solid #000;
    }


    button {
        background: #000;
        color: #fff;
        border: none;
        font-size: 16px;
        cursor: pointer;
    }

    button:hover {
        background: #333;
    }


    .form-container p {
        text-align: center;
        font-size: 12px;
        margin-top: 15px;
    }

    .form-container a {
        color: blue;
        text-decoration: none;
    }

    .form-container a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="form-container">
    <h2>Login</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="register">Register</a></p>
</div>
</body>
</html>
