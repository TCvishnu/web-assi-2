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
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        background: linear-gradient(135deg, #6B73FF, #000DFF); 
        color: #333; 
        margin: 0; 
    }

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
        font-weight: 500;
        margin-left: 15px;
        transition: 0.3s;
    }

    header a:hover {
        color: #fff;
        text-decoration: underline;
    }

    main {
        padding: 25px;
        max-width: 1000px;
        margin: 30px auto;
    }

    h1 {
        text-align: center;
        margin-bottom: 30px;
        color: #fff;
    }

    .message {
        background: #e6f7e6;
        color: #2d8a2d;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
        font-weight: 500;
    }

    .course {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        display: flex;
        gap: 20px;
        align-items: center;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        transition: transform 0.2s;
    }

    .course:hover {
        transform: translateY(-5px);
    }

    .course img {
        width: 140px;
        height: 90px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #ddd;
    }

    .course-details {
        flex: 1;
    }

    .course-details h3 {
        margin: 0 0 10px 0;
        color: #0d0d33;
    }

    .course-details p {
        margin: 0 0 8px 0;
        font-size: 14px;
        color: #555;
    }

    .course-details small {
        color: #777;
    }

    .course form button {
        padding: 10px 16px;
        background: #6B73FF;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: 0.3s;
    }

    .course form button:hover {
        background: #5a62e0;
    }

    .enrolled-box {
        padding: 10px 16px;
        background: #28a745;
        color: #fff;
        border-radius: 8px;
        font-weight: bold;
        text-align: center;
    }

    main p {
        text-align: center;
        color: #fff;
        font-size: 16px;
    }
</style>

</head>
<body>
<header>
    <div>Welcome, <?= htmlspecialchars($userName) ?></div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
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
