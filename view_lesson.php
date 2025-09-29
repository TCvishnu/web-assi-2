<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

$lessonId = $_GET['lesson_id'] ?? 0;

$stmt = $pdo->prepare("SELECT l.*, c.title AS course_title FROM lessons l JOIN courses c ON l.course_id = c.id WHERE l.id = ?");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    die("Lesson not found.");
}

$pdo->prepare("INSERT INTO progress_events (user_id, lesson_id, course_id, event_type) VALUES (?, ?, ?, 'view')")
    ->execute([$userId, $lessonId, $lesson['course_id']]);

?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($lesson['title']) ?></title>
    <style>
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #000;
            color: #fff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        .back-link:hover {
            background-color: #333;
        }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($lesson['title']) ?></h1>
    <h3>Course: <?= htmlspecialchars($lesson['course_title']) ?></h3>

    <?php if ($lesson['content_type'] === 'video' && $lesson['video_url']): ?>
        <video width="640" height="360" controls>
            <source src="<?= htmlspecialchars($lesson['video_url']) ?>" type="video/mp4">
        </video>
    <?php endif; ?>

    <?php if ($lesson['content_type'] === 'text'): ?>
        <div><?= nl2br(htmlspecialchars($lesson['content'])) ?></div>
    <?php endif; ?>

    <?php if ($lesson['content_type'] === 'quiz'): ?>
        <a href="quiz.php?lesson_id=<?= $lesson['id'] ?>">Take Quiz</a>
    <?php endif; ?>

    <p><a class="back-link" href="lessons?course_id=<?= $lesson['course_id'] ?>">Back to Lessons</a></p>
</body>
</html>
