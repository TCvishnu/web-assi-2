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
<html>
<head><title>Create Course</title></head>
<body>
<h1>Create Course</h1>
<form method="POST">
    <input type="text" name="title" placeholder="Course Title" required><br><br>
    <textarea name="short_desc" placeholder="Short Description"></textarea><br><br>
    <textarea name="description" placeholder="Full Description"></textarea><br><br>
    <button type="submit">Create Course</button>
</form>
<a href="instructor_dashboard.php">Back to Dashboard</a>
</body>
</html>
