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

// Fetch all published courses
$stmt = $pdo->query("
    SELECT c.id, c.title, c.short_desc, c.price_cents, c.currency, c.thumbnail_path, u.name AS instructor_name
    FROM courses c
    JOIN users u ON c.instructor_id = u.id
    WHERE c.status = 'published'
    ORDER BY c.created_at DESC
");
$courses = $stmt->fetchAll();

// Get all enrolled course IDs for this student
$enrolledCourseIds = [];
if ($role === 'student') {
    $enrollStmt = $pdo->prepare("SELECT course_id FROM enrollments WHERE user_id = ?");
    $enrollStmt->execute([$userId]);
    $enrolledCourseIds = $enrollStmt->fetchAll(PDO::FETCH_COLUMN);
}

// Handle enrollment
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    $courseId = intval($_POST['course_id']);

    if (!in_array($courseId, $enrolledCourseIds)) {
        $enroll = $pdo->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
        $enroll->execute([$userId, $courseId]);
        $message = "Successfully enrolled in the course!";
        $enrolledCourseIds[] = $courseId; // Update array to show enrolled status immediately
    } else {
        $message = "You are already enrolled in this course.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Courses</title>
<style>
    body { font-family: Arial,sans-serif; background:#fff; color:#000; margin:0; }
    header { background:#000; color:#fff; padding:15px 20px; display:flex; justify-content:space-between; align-items:center; }
    header a { color:#fff; text-decoration:none; font-weight:bold; margin-left:15px; }
    main { padding:20px; max-width:1000px; margin:auto; }
    h1 { margin-bottom:20px; }
    .message { background:#e0ffe0; padding:10px; border:1px solid #0a0; margin-bottom:15px; border-radius:4px; }
    .course { border:1px solid #000; padding:15px; margin-bottom:15px; border-radius:6px; display:flex; gap:15px; align-items:center; }
    .course img { width:120px; height:80px; object-fit:cover; border-radius:4px; }
    .course-details { flex:1; }
    .course-details h3 { margin:0 0 5px 0; }
    .course-details p { margin:0 0 5px 0; font-size:14px; }
    .course-details small { color:#555; }
    .course form button { padding:8px 12px; background:#000; color:#fff; border:none; border-radius:4px; cursor:pointer; }
    .course form button:hover { background:#333; }
    .enrolled-box { padding:8px 12px; background:#4CAF50; color:#fff; border-radius:4px; font-weight:bold; text-align:center; }
</style>
</head>
<body>
<header>
    <div>Welcome, <?= htmlspecialchars($userName) ?></div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
        <a href="quizzes">Quizzes</a>
        <a href="logout">Logout</a>
    </div>
</header>

<main>
    <h1>All Courses</h1>

    <?php if (!empty($message)): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (empty($courses)): ?>
        <p>No courses available at the moment.</p>
    <?php else: ?>
        <?php foreach ($courses as $course): ?>
            <div class="course">
                <img src="<?= htmlspecialchars($course['thumbnail_path'] ?: 'thumbnails/default.jpg') ?>" alt="<?= htmlspecialchars($course['title']) ?>">
                <div class="course-details">
                    <h3><?= htmlspecialchars($course['title']) ?></h3>
                    <p><?= htmlspecialchars($course['short_desc']) ?></p>
                    <small>Instructor: <?= htmlspecialchars($course['instructor_name']) ?> | Price: <?= $course['price_cents'] > 0 ? "₹".($course['price_cents']/100) : "Free" ?></small>
                </div>
                <?php if ($role === 'student'): ?>
                    <?php if (in_array($course['id'], $enrolledCourseIds)): ?>
                        <div class="enrolled-box">Enrolled</div>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                            <button type="submit">Enroll</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
