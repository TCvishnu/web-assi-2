<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$role = $_SESSION['role'];

// Fetch enrolled courses
$enrolledCourses = [];
if ($role === 'student') {
    $stmt = $pdo->prepare("
        SELECT c.id, c.title, c.short_desc, e.progress_percent
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.user_id = ?
    ");
    $stmt->execute([$userId]);
    $enrolledCourses = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<style>
    body { font-family: Arial,sans-serif; background:#fff; color:#000; margin:0; }
    /* Navbar */
    nav {
        background:#000;
        color:#fff;
        display:flex;
        justify-content:space-between;
        padding:10px 20px;
        align-items:center;
    }
    nav a { color:#fff; text-decoration:none; margin-left:15px; font-weight:bold; }
    nav a:hover { text-decoration:underline; }
    nav .brand { font-size:18px; font-weight:bold; }
    main { padding:20px; max-width:900px; margin:auto; }
    h1 { margin-bottom:20px; }
    .course { border:1px solid #000; padding:15px; margin-bottom:15px; border-radius:6px; }
    .course h3 { margin:0 0 10px 0; }
    .course p { margin:0 0 5px 0; font-size:14px; }
    .course a { display:inline-block; margin-top:10px; padding:8px 12px; background:#000; color:#fff; text-decoration:none; border-radius:4px; }
    .course a:hover { background:#333; }
</style>
</head>
<body>
<nav>
    <div class="brand">E-Learning Platform</div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
        <a href="quizzes">Quizzes</a>
        <a href="logout">Logout</a>
    </div>
</nav>

<main>
    <h1>My Courses</h1>

    <?php if (empty($enrolledCourses)): ?>
        <p>You are not enrolled in any courses yet.</p>
    <?php else: ?>
        <?php foreach ($enrolledCourses as $course): ?>
            <div class="course">
                <h3><?= htmlspecialchars($course['title']) ?></h3>
                <p><?= htmlspecialchars($course['short_desc']) ?></p>
                <p>Progress: <?= $course['progress_percent'] ?? 0 ?>%</p>
                <a href="lessons.php?course_id=<?= $course['id'] ?>">Go to Course</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
