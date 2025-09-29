<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$lessonId = $_GET['lesson_id'] ?? 0;


$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE lesson_id = ?");
$stmt->execute([$lessonId]);
$quiz = $stmt->fetch();
if (!$quiz) die("Quiz not found for this lesson.");


$stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$stmt->execute([$quiz['id']]);
$questions = $stmt->fetchAll();


$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?");
$stmt->execute([$quiz['id'], $userId]);
$previousAttempt = $stmt->fetch();

$submitted = false;
$score = 0;
$maxScore = 0;

$stmt = $pdo->prepare("SELECT course_id FROM lessons WHERE id = ?");
$stmt->execute([$lessonId]);
$lessonRow = $stmt->fetch();
$courseId = $lessonRow['course_id'] ?? 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$previousAttempt) {
    $pdo->prepare("INSERT INTO quiz_attempts (quiz_id, user_id) VALUES (?, ?)")->execute([$quiz['id'], $userId]);
    $attemptId = $pdo->lastInsertId();

    foreach ($questions as $q) {
        $answer = $_POST['q' . $q['id']] ?? null;
        $correctAnswers = json_decode($q['correct_json'], true);
        $isCorrect = 0;
        $points = 0;

        if ($q['type'] === 'mcq' && $answer !== null && in_array($answer, $correctAnswers)) {
            $isCorrect = 1;
            $points = $q['points'];
        }

        $pdo->prepare("INSERT INTO answers (attempt_id, question_id, answer_json, is_correct, points_awarded)
                      VALUES (?, ?, ?, ?, ?)")
            ->execute([$attemptId, $q['id'], json_encode($answer), $isCorrect, $points]);

        $score += $points;
        $maxScore += $q['points'];
    }

    $pdo->prepare("UPDATE quiz_attempts SET score = ?, finished_at = NOW(), graded = 1 WHERE id = ?")
        ->execute([$score, $attemptId]);
    
    $pdo->prepare("
        INSERT INTO progress_events (user_id, lesson_id, course_id, event_type)
        VALUES (?, ?, ?, 'quiz_complete')
    ")->execute([$userId, $lessonId, $courseId]);


    $submitted = true;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($quiz['title']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f4f4f4; }
        h1 { margin-bottom: 20px; }
        .question { margin-bottom: 15px; padding: 10px; background: #fff; border-radius: 5px; }
        .correct { background: #e0ffe0; padding: 5px; border-radius: 3px; display: inline-block; }
        .incorrect { background: #ffe0e0; padding: 5px; border-radius: 3px; display: inline-block; }
        button { padding: 10px 15px; background: #000; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #333; }
        .message { padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .success { background: #e0ffe0; border: 1px solid #0a0; }
        label { cursor: pointer; }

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

<h1><?= htmlspecialchars($quiz['title']) ?></h1>

<?php if ($submitted || $previousAttempt): ?>
    <div class="message success">
        <?php if ($submitted): ?>
            <p>Quiz submitted! You scored <?= $score ?> / <?= $maxScore ?></p>
        <?php else: ?>
            <p>You have already attempted this quiz. Your score: <?= $previousAttempt['score'] ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="POST">
    <?php foreach ($questions as $q): ?>
        <?php
            $choices = $q['type'] === 'mcq' ? json_decode($q['choices_json'], true) : [];
            $correctAnswers = json_decode($q['correct_json'], true);
            $userAnswer = $submitted ? json_decode($answer ?? '', true) : null;
        ?>
        <div class="question">
            <p><strong><?= htmlspecialchars($q['stem']) ?></strong></p>
            <?php if ($q['type'] === 'mcq'): ?>
                <?php foreach ($choices as $key => $val): ?>
                    <?php
                        $isUserChoice = ($submitted || $previousAttempt) && $key == $userAnswer;
                        $isCorrectChoice = ($submitted || $previousAttempt) && in_array($key, $correctAnswers);
                        $class = '';
                        if ($isUserChoice) $class = $isCorrectChoice ? 'correct' : 'incorrect';
                    ?>
                    <label class="<?= $class ?>">
                        <input type="radio" name="q<?= $q['id'] ?>" value="<?= $key ?>" <?= ($submitted || $previousAttempt) ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($val) ?>
                        <?php if ($class === 'correct'): ?>✔<?php elseif ($class === 'incorrect'): ?>✖<?php endif; ?>
                    </label><br>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if (!$submitted && !$previousAttempt): ?>
        <button type="submit">Submit Quiz</button>
    <?php endif; ?>
</form>

<p><a class="back-link" href="lessons?course_id=<?= $courseId ?>">Back to Lessons</a></p>

</body>
</html>
