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
    body { font-family: Arial,sans-serif; background:#fff; color:#000; margin:0; }
    header { background:#000; color:#fff; padding:15px 20px; display:flex; justify-content:space-between; align-items:center; }
    header a { color:#fff; text-decoration:none; font-weight:bold; margin-left:15px; }
    main { padding:20px; max-width:900px; margin:auto; }
    h1 { margin-bottom:20px; }
    .lesson { border:1px solid #000; padding:15px; margin-bottom:15px; border-radius:6px; display:flex; justify-content:space-between; align-items:center; }
    .lesson h3 { margin:0; }
    .lesson p { margin:5px 0 0 0; font-size:14px; color:#555; }
    .lesson a, .lesson span { padding:8px 12px; border-radius:4px; text-decoration:none; font-weight:bold; }
    .lesson a { background:#000; color:#fff; }
    .lesson a:hover { background:#333; }
    .enrolled { background:#28a745; color:#fff; display:inline-block; }
</style>
</head>
<body>
<header>
    <div><?= htmlspecialchars($course['title']) ?></div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
        <a href="logout">Logout</a>
    </div>
</header>

<main>
    <h1>Lessons</h1>

    <?php if (!$isEnrolled && $role === 'student'): ?>
        <p>You must <a href="courses.php">enroll in this course</a> to access the lessons.</p>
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
                            <a href="quiz.php?lesson_id=<?= $lesson['id'] ?>">Take Quiz</a>
                        <?php else: ?>
                            <a href="view_lesson.php?lesson_id=<?= $lesson['id'] ?>">View Lesson</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="enrolled">Not Enrolled</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
