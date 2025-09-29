<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$courseId = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;


$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND status = 'published'");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found or not published.");
}


$stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY position ASC");
$stmt->execute([$courseId]);
$lessons = $stmt->fetchAll();


$isEnrolled = false;
if ($role === 'student') {
    $check = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $check->execute([$userId, $courseId]);
    $isEnrolled = $check->rowCount() > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($course['title']) ?> - Lessons</title>
<style>
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background: #6B73FF;
        color: #333; 
        margin: 0; 
    }

    /* Navbar */
    header {
        background: #0d0d33;
        color: #fff;
        padding: 15px 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    header a {
        color: #6B73FF;
        text-decoration: none;
        margin-left: 15px;
        font-weight: 500;
        transition: 0.3s;
    }

    header a:hover {
        color: #fff;
        text-decoration: underline;
    }

    header .course-title {
        font-size: 20px;
        font-weight: 600;
    }

    main {
        max-width: 900px;
        margin: 30px auto;
        padding: 0 20px;
    }

    h1 {
        color: #fff;
        text-align: center;
        margin-bottom: 30px;
    }

    /* Lessons */
    .lesson {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: transform 0.2s;
    }

    .lesson:hover {
        transform: translateY(-3px);
    }

    .lesson h3 {
        margin: 0 0 10px 0;
        color: #0d0d33;
    }

    .lesson p {
        margin: 0;
        font-size: 14px;
        color: #555;
    }

    .lesson a, .lesson span {
        padding: 10px 15px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
    }

    .lesson a {
        background: #6B73FF;
        color: #fff;
    }

    .lesson a:hover {
        background: #5a62e0;
    }

    .not-enrolled {
        background: #ccc;
        color: #555;
        display: inline-block;
    }

    /* Enrollment notice */
    .enroll-msg {
        text-align: center;
        font-size: 16px;
        color: #fff;
        margin-bottom: 20px;
    }

    .enroll-msg a {
        color: #fff;
        text-decoration: underline;
    }
</style>
</head>
<body>
<header>
    <div class="course-title"><?= htmlspecialchars($course['title']) ?></div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
        <a href="logout">Logout</a>
    </div>
</header>

<main>
    <h1>Lessons</h1>

    <?php if (!$isEnrolled && $role === 'student'): ?>
        <p class="enroll-msg">You must <a href="courses.php">enroll in this course</a> to access the lessons.</p>
    <?php else: ?>
        <?php foreach ($lessons as $lesson): ?>
            <div class="lesson">
                <div>
                    <h3><?= htmlspecialchars($lesson['title']) ?></h3>
                    <p>Type: <?= ucfirst($lesson['content_type']) ?> | Duration: <?= $lesson['duration_seconds'] ? $lesson['duration_seconds'].' sec' : '-' ?></p>
                </div>
                <?php if ($role === 'student'): ?>
                    <?php if ($isEnrolled): ?>
                        <?php if ($lesson['content_type'] === 'quiz'): ?>
                            <a href="quiz?lesson_id=<?= $lesson['id'] ?>">Take Quiz</a>
                        <?php else: ?>
                            <a href="view-lesson?lesson_id=<?= $lesson['id'] ?>">View Lesson</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="not-enrolled">Not Enrolled</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
