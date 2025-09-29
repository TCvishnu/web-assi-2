<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

$lessonId = $_GET['lesson_id'] ?? 0;

// Fetch lesson
$stmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ?");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();
if (!$lesson) die("Lesson not found.");

// Check if quiz exists for this lesson
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
$stmt->execute([$lessonId]);
$quiz = $stmt->fetch();

// Create quiz if it doesn’t exist
if (!$quiz) {
    $stmt = $pdo->prepare("INSERT INTO quizzes (lesson_id, title) VALUES (?, ?)");
    $stmt->execute([$lessonId, "Quiz for lesson: " . $lesson['title']]);
    $quizId = $pdo->lastInsertId();
} else {
    $quizId = $quiz['id'];
}

// Add question
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stem = $_POST['stem'];
    $type = $_POST['type'];
    $choicesInput = $_POST['choices'] ?? '[]';
    $correctInput = $_POST['correct'] ?? '[]';

    $choices = json_decode($choicesInput, true);
    $correct = json_decode($correctInput, true);

    if (!is_array($choices)) $choices = [];
    if (!is_array($correct)) $correct = [];

    $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, type, stem, choices_json, correct_json) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$quizId, $type, $stem, json_encode($choices), json_encode($correct)]);

}
$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$stmt->execute([$quizId]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Quiz - Lesson <?= htmlspecialchars($lesson['title']) ?></title>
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

    .question-card {
        background: #fafafa;
        border: 1px solid #000;
        border-radius: 6px;
        padding: 15px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .question-card h3 {
        margin: 0;
        font-size: 16px;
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
    <h1>Create Questions for Quiz</h1>
    <h2>Lesson: <?= htmlspecialchars($lesson['title']) ?></h2>

    <form method="POST">
        <textarea name="stem" placeholder="Question Text" rows="3" required></textarea>
        <select name="type" required>
            <option value="mcq">MCQ (Single answer)</option>
            <option value="multi">Multiple Choice</option>
            <option value="short">Short Answer</option>
        </select>
        <textarea name="choices" placeholder="Choices (JSON array) - for MCQ/multi" rows="2"></textarea>
        <textarea name="correct" placeholder="Correct answer(s) (JSON array)" rows="2"></textarea>
        <button type="submit">Add Question</button>
    </form>

    <h2>Existing Questions</h2>
    <?php foreach ($questions as $q): ?>
        <div class="question-card">
            <h3><?= htmlspecialchars($q['stem']) ?> (<?= $q['type'] ?>)</h3>
        </div>
    <?php endforeach; ?>

    <a class="back-link" href="manage_course.php?course_id=<?= $lesson['course_id'] ?>">&larr; Back to Course</a>
</main>
</body>
</html>
