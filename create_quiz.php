<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

$lessonId = $_GET['lesson_id'] ?? 0;

// Check if quiz exists for this lesson
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
$stmt->execute([$lessonId]);
$quiz = $stmt->fetch();

// Create quiz if it doesn’t exist
if (!$quiz) {
    $stmt = $pdo->prepare("INSERT INTO quizzes (lesson_id, title) VALUES (?, ?)");
    $stmt->execute([$lessonId, "Quiz for lesson $lessonId"]);
    $quizId = $pdo->lastInsertId();
} else {
    $quizId = $quiz['id'];
}

// Add question
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stem = $_POST['stem'];
    $type = $_POST['type'];
    $choices = $_POST['choices'] ?? [];
    $correct = $_POST['correct'] ?? [];

    $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, type, stem, choices_json, correct_json) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$quizId, $type, $stem, json_encode($choices), json_encode($correct)]);
}

$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$stmt->execute([$quizId]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><title>Create Quiz</title></head>
<body>
<h1>Create Questions for Quiz (Lesson <?= $lessonId ?>)</h1>
<form method="POST">
    <textarea name="stem" placeholder="Question" required></textarea><br><br>
    <select name="type">
        <option value="mcq">MCQ (Single answer)</option>
        <option value="multi">Multiple Choice</option>
        <option value="short">Short Answer</option>
    </select><br><br>
    <textarea name="choices" placeholder="Choices JSON (for MCQ/multi)"></textarea><br><br>
    <textarea name="correct" placeholder="Correct answer(s) JSON"></textarea><br><br>
    <button type="submit">Add Question</button>
</form>

<h2>Existing Questions</h2>
<?php foreach ($questions as $q): ?>
    <div>
        <?= htmlspecialchars($q['stem']) ?> (<?= $q['type'] ?>)
    </div>
<?php endforeach; ?>

<a href="manage_course.php?course_id=<?= $quiz['lesson_id'] ?>">Back to Course</a>
</body>
</html>
