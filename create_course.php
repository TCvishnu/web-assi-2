<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $slug = strtolower(preg_replace("/[^a-zA-Z0-9]+/", "-", $title));
    $short_desc = $_POST['short_desc'] ?? '';
    $desc = $_POST['description'] ?? '';
    
    $stmt = $pdo->prepare("INSERT INTO courses (instructor_id, title, slug, short_desc, description, status) VALUES (?, ?, ?, ?, ?, 'draft')");
    $stmt->execute([$userId, $title, $slug, $short_desc, $desc]);
    
    header("Location: instructor_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Course</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f4f4f4;
        margin: 0;
        padding: 0;
    }

    nav {
        background: #000;
        color: #fff;
        display: flex;
        justify-content: space-between;
        padding: 15px 20px;
        align-items: center;
    }

    nav .brand {
        font-size: 20px;
        font-weight: bold;
    }

    nav a {
        color: #fff;
        text-decoration: none;
        margin-left: 15px;
        font-weight: bold;
    }

    nav a:hover {
        text-decoration: underline;
    }

    main {
        max-width: 700px;
        margin: 40px auto;
        background: #fff;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }

    h1 {
        text-align: center;
        margin-bottom: 25px;
    }

    form input[type="text"],
    form textarea {
        width: 100%;
        padding: 12px;
        margin-bottom: 15px;
        border: 1px solid #000;
        border-radius: 5px;
        font-size: 14px;
        resize: vertical;
    }

    form input:focus,
    form textarea:focus {
        outline: 2px solid #000;
    }

    form button {
        background: #000;
        color: #fff;
        padding: 12px 20px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        width: 100%;
        transition: background 0.3s ease;
    }

    form button:hover {
        background: #333;
    }

    .back-link {
        display: inline-block;
        margin-top: 15px;
        text-decoration: none;
        color: #000;
        font-weight: bold;
        transition: color 0.3s ease;
    }

    .back-link:hover {
        color: #555;
    }
</style>
</head>
<body>
<nav>
    <div class="brand">Instructor Panel</div>
    <div>
        <a href="instructor_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main>
    <h1>Create New Course</h1>
    <form method="POST">
        <input type="text" name="title" placeholder="Course Title" required>
        <textarea name="short_desc" placeholder="Short Description" rows="3"></textarea>
        <textarea name="description" placeholder="Full Description" rows="6"></textarea>
        <button type="submit">Create Course</button>
    </form>
    <a class="back-link" href="instructor_dashboard.php">&larr; Back to Dashboard</a>
</main>
</body>
</html>
