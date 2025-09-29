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
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #6B73FF; 
            color: #333; 
            margin: 0; 
            padding: 0; 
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
            margin-left: 15px;
            font-weight: 500;
            transition: 0.3s;
        }

        header a:hover {
            color: #fff;
            text-decoration: underline;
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

        .question {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .question p {
            font-weight: 600;
            margin-bottom: 12px;
            color: #0d0d33;
        }

        label {
            display: block;
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
            background: #f0f0f0;
        }

        label:hover {
            background: #e0e0ff;
        }

        input[type="radio"] {
            margin-right: 8px;
        }

        .correct {
            background: #6BFFB8; /* green accent */
            color: #0d0d33;
        }

        .incorrect {
            background: #FF6B6B; /* red accent */
            color: #fff;
        }

        button, .back-link {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: 0.3s;
        }

        button {
            background: #6B73FF;
            color: #fff;
        }

        button:hover {
            background: #5a62e0;
        }

        .back-link {
            background: #0d0d33;
            color: #6B73FF;
        }

        .back-link:hover {
            background: #0d0d33;
            color: #fff;
        }

        .message {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 10px;
            background: #fff;
            text-align: center;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .success {
            border-left: 5px solid #6BFFB8;
            color: #0d0d33;
        }
    </style>
</head>
<body>
<header>
    <div><?= htmlspecialchars($quiz['title']) ?></div>
    <div>
        <a href="dashboard">Dashboard</a>
        <a href="courses">All Courses</a>
        <a href="logout">Logout</a>
    </div>
</header>

<main>
    <h1><?= htmlspecialchars($quiz['title']) ?></h1>

    <?php if ($submitted || $previousAttempt): ?>
        <div class="message success">
            <?php if ($submitted): ?>
                <p>Quiz submitted! You scored <?= $score ?> / <?= $maxScore ?></p>
            <?php else: ?>
                <p>You can only attempt the quiz once. Your score: <?= $previousAttempt['score'] ?></p>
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
                <p><?= htmlspecialchars($q['stem']) ?></p>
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
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if (!$submitted && !$previousAttempt): ?>
            <button type="submit">Submit Quiz</button>
        <?php endif; ?>
    </form>

    <a class="back-link" href="lessons?course_id=<?= $courseId ?>">Back to Lessons</a>
</main>
</body>
</html>
