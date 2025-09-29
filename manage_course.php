<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

$courseId = $_GET['course_id'] ?? 0;

// Fetch course
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND instructor_id = ?");
$stmt->execute([$courseId, $_SESSION['user_id']]);
$course = $stmt->fetch();
if (!$course) die("Course not found.");

// Publish course if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_course'])) {
    $stmt = $pdo->prepare("UPDATE courses SET status = 'published' WHERE id = ? AND instructor_id = ?");
    $stmt->execute([$courseId, $_SESSION['user_id']]);
    $course['status'] = 'published'; // Update status locally
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lesson_title'])) {
    $title = $_POST['lesson_title'];
    $type = $_POST['content_type'];
    $content = $_POST['content'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO lessons (course_id, title, content_type, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$courseId, $title, $type, $content]);
    header("Location: manage_course.php?course_id=$courseId");
    exit;
}

// Fetch lessons
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ?");
$stmt->execute([$courseId]);
$lessons = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Course</title>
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
        max-width: 900px;
        margin: 40px auto;
        background: #fff;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    }

    h1, h2 {
        text-align: center;
        margin-bottom: 25px;
    }

    form input[type="text"], form select, form textarea {
        width: 100%;
        padding: 12px;
        margin-bottom: 15px;
        border: 1px solid #000;
        border-radius: 5px;
        font-size: 14px;
        resize: vertical;
    }

    form input:focus, form select:focus, form textarea:focus {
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

    .lesson-card {
        border: 1px solid #000;
        border-radius: 6px;
        padding: 15px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fafafa;
    }

    .lesson-card h3 {
        margin: 0;
    }

    .lesson-card a {
        padding: 6px 12px;
        background: #000;
        color: #fff;
        text-decoration: none;
        border-radius: 4px;
        font-size: 14px;
    }

    .lesson-card a:hover {
        background: #333;
    }

    .back-link {
        display: inline-block;
        margin-top: 20px;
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
    <h1>Manage Course: <?= htmlspecialchars($course['title']) ?></h1>

    <h2>Add Lesson</h2>
    <form method="POST">
        <input type="text" name="lesson_title" placeholder="Lesson Title" required>
        <select name="content_type">
            <option value="video">Video</option>
            <option value="text">Text</option>
            <option value="quiz">Quiz</option>
        </select>
        <textarea name="content" placeholder="Lesson content (for text lessons)" rows="4"></textarea>
        <button type="submit">Add Lesson</button>
    </form>

    <h2>Lessons</h2>
    <?php foreach ($lessons as $lesson): ?>
        <div class="lesson-card">
            <h3><?= htmlspecialchars($lesson['title']) ?> (<?= $lesson['content_type'] ?>)</h3>
            <?php if ($lesson['content_type'] === 'quiz'): ?>
                <a href="create_quiz.php?lesson_id=<?= $lesson['id'] ?>">Add Questions</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($course['status'] === 'draft'): ?>
    <form method="POST" style="text-align:center; margin-bottom:20px;">
        <button type="submit" name="publish_course" style="background:#28a745;">Publish Course</button>
    </form>
<?php else: ?>
    <p style="text-align:center; font-weight:bold; color:#28a745;">Course is Published ✅</p>
<?php endif; ?>

    <a class="back-link" href="instructor_dashboard.php">&larr; Back to Dashboard</a>
</main>
</body>
</html>
