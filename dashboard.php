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
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background: #6B73FF;
        color: #333; 
        margin: 0; 
    }

    /* Navbar */
    nav {
        background: #0d0d33;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 25px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    nav .brand {
        font-size: 20px;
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
        padding: 25px;
        max-width: 900px;
        margin: 30px auto;
    }

    h1 {
        color: #fff;
        text-align: center;
        margin-bottom: 30px;
    }

    /* Courses */
    .course {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        transition: transform 0.2s;
    }

    .course:hover {
        transform: translateY(-5px);
    }

    .course h3 {
        margin: 0 0 10px 0;
        color: #0d0d33;
    }

    .course p {
        margin: 0 0 10px 0;
        font-size: 14px;
        color: #555;
    }

    .course a {
        display: inline-block;
        margin-top: 10px;
        padding: 10px 15px;
        background: #6B73FF;
        color: #fff;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        transition: 0.3s;
    }

    .course a:hover {
        background: #5a62e0;
    }

    /* Progress bar */
    /* Progress bar */
.progress-container {
    background: #e0e0e0;
    border-radius: 20px; /* Make container rounded */
    overflow: hidden;
    height: 28px;
    margin-bottom: 15px;
}

.progress-bar {
    height: 100%;
    background: #6B73FF; /* Blue accent */
    text-align: center;
    color: #fff;
    font-weight: bold;
    line-height: 28px;
    transition: width 0.5s ease-in-out;
    border-radius: 20px; /* Fully rounded ends */
}


    /* Empty courses text */
    main p {
        text-align: center;
        font-size: 16px;
        color: #fff;
    }
</style>

</head>
<body>
<nav>
    <div class="brand">Welcome Nakhilesh to E-learning Platform</div>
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
<div class="progress-container">
    <div class="progress-bar" style="width: <?= $course['progress_percent'] ?>%;">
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
