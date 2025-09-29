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
<html>
<head><title>Manage Course</title></head>
<body>
<h1>Manage Course: <?= htmlspecialchars($course['title']) ?></h1>

<h2>Add Lesson</h2>
<form method="POST">
    <input type="text" name="lesson_title" placeholder="Lesson Title" required><br><br>
    <select name="content_type">
        <option value="video">Video</option>
        <option value="text">Text</option>
        <option value="quiz">Quiz</option>
    </select><br><br>
    <textarea name="content" placeholder="Lesson content"></textarea><br><br>
    <button type="submit">Add Lesson</button>
</form>

<h2>Lessons</h2>
<?php foreach ($lessons as $lesson): ?>
    <div>
        <strong><?= htmlspecialchars($lesson['title']) ?></strong> (<?= $lesson['content_type'] ?>)
        <?php if ($lesson['content_type'] === 'quiz'): ?>
            <a href="create_quiz.php?lesson_id=<?= $lesson['id'] ?>">Add Questions</a>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<a href="instructor_dashboard.php">Back to Dashboard</a>
</body>
</html>
