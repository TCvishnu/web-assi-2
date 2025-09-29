<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$enrolledCourses = [];
if ($role === 'student') {

    $stmt = $pdo->prepare("
        SELECT c.id, c.title, c.short_desc
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.user_id = ?
    ");
    $stmt->execute([$userId]);
    $courses = $stmt->fetchAll();

    foreach ($courses as $course) {

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE course_id = ?");
        $stmt->execute([$course['id']]);
        $totalLessons = $stmt->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT l.id)
            FROM lessons l
            LEFT JOIN progress_events p ON l.id = p.lesson_id AND p.user_id = ? AND p.event_type = 'complete'
            LEFT JOIN quizzes qz ON l.id = qz.lesson_id
            LEFT JOIN quiz_attempts qa ON qz.id = qa.quiz_id AND qa.user_id = ?
            WHERE l.course_id = ? AND (p.id IS NOT NULL OR qa.id IS NOT NULL)
        ");
        $stmt->execute([$userId, $userId, $course['id']]);
        $completed = $stmt->fetchColumn();

        $course['progress_percent'] = $totalLessons > 0 ? round(($completed / $totalLessons) * 100) : 0;

        $enrolledCourses[] = $course;
    }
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

                <!-- Progress bar -->
                <div style="background:#ddd; border-radius:5px; overflow:hidden; margin:5px 0;">
                    <div style="width:<?= $course['progress_percent'] ?>%; background:#28a745; padding:5px 0; text-align:center; color:#fff; font-weight:bold;">
                        <?= $course['progress_percent'] ?>%
                    </div>
                </div>

                <a href="lessons?course_id=<?= $course['id'] ?>">Go to Course</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
