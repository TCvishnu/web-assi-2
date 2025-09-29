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
<title>Create New Course</title>
<style>
    /* Base */
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        background: #6B73FF;
        background: linear-gradient(135deg, #6B73FF, #000D33);
        color: #fff;
    }

    nav {
        background: #0d0d33;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    nav .brand {
        font-size: 22px;
        font-weight: 600;
    }

    nav a {
        color: #6B73FF;
        text-decoration: none;
        margin-left: 15px;
        font-weight: 500;
        transition: 0.3s;
    }

    nav a:hover {
        color: #fff;
        text-decoration: underline;
    }

    main {
        max-width: 600px;
        margin: 50px auto;
        background: #fff;
        color: #0d0d33;
        border-radius: 16px;
        padding: 30px 25px;
        box-shadow: 0 12px 25px rgba(0,0,0,0.25);
    }

    h1 {
        text-align: center;
        margin-bottom: 25px;
        font-size: 28px;
        color: #0d0d33;
    }

    form input[type="text"],
    form textarea {
        width: 100%;
        padding: 14px 15px;
        margin-bottom: 20px;
        border: 1px solid #6B73FF;
        border-radius: 12px;
        font-size: 15px;
        transition: border 0.3s, box-shadow 0.3s;
    }

    form input[type="text"]:focus,
    form textarea:focus {
        outline: none;
        border-color: #5a62e0;
        box-shadow: 0 0 8px rgba(107, 115, 255, 0.5);
    }

    form button {
        width: 100%;
        padding: 14px 0;
        border: none;
        border-radius: 12px;
        background: #6B73FF;
        color: #fff;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s, transform 0.2s;
    }

    form button:hover {
        background: #5a62e0;
        transform: translateY(-2px);
    }

    .back-link {
        display: inline-block;
        margin-top: 20px;
        text-decoration: none;
        color: #6B73FF;
        font-weight: 600;
        transition: color 0.3s;
    }

    .back-link:hover {
        color: #5a62e0;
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
