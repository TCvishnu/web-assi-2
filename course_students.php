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

// Fetch enrolled students with real progress
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email,
    ROUND(
        100 * (
            SELECT COUNT(DISTINCT lesson_id)
            FROM progress_events pe
            JOIN lessons l ON pe.lesson_id = l.id
            WHERE pe.user_id = u.id 
              AND l.course_id = ?
              AND pe.event_type = 'complete'
        ) / GREATEST((SELECT COUNT(*) FROM lessons WHERE course_id = ?),1), 2
    ) AS progress_percent
    FROM enrollments e
    JOIN users u ON e.user_id = u.id
    WHERE e.course_id = ?
");
$stmt->execute([$courseId, $courseId, $courseId]);
$students = $stmt->fetchAll();


// Fetch quizzes for the course
$stmt = $pdo->prepare("
    SELECT q.id, q.lesson_id, q.title
    FROM quizzes q
    JOIN lessons l ON q.lesson_id = l.id
    WHERE l.course_id = ?
");
$stmt->execute([$courseId]);
$quizzes = $stmt->fetchAll();

// Prepare quiz marks
$quizMarks = [];
foreach ($quizzes as $quiz) {
    $stmt = $pdo->prepare("
        SELECT user_id, score
        FROM quiz_attempts
        WHERE quiz_id = ?
    ");
    $stmt->execute([$quiz['id']]);
    foreach ($stmt->fetchAll() as $attempt) {
        $quizMarks[$attempt['user_id']][$quiz['id']] = $attempt['score'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enrolled Students</title>
<style>
/* Base styling */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #6B73FF;
    background: linear-gradient(135deg, #6B73FF, #000D33);
    margin: 0;
    color: #0d0d33;
}

/* Navbar */
nav {
    background: #0d0d33;
    color: #fff;
    display: flex;
    justify-content: space-between;
    padding: 15px 25px;
    align-items: center;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

nav a {
    color: #6B73FF;
    text-decoration: none;
    margin-left: 15px;
    font-weight: 500;
    transition: 0.3s;
}

nav a:hover {
    color: #fff;
    text-decoration: underline;
}

/* Main content */
main {
    max-width: 1100px;
    margin: 50px auto;
    padding: 30px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 12px 25px rgba(0,0,0,0.25);
}

/* Heading */
h1 {
    text-align: center;
    margin-bottom: 30px;
    font-size: 28px;
}

/* Table styling */
table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

th, td {
    padding: 12px 15px;
    text-align: left;
}

th {
    background: #6B73FF;
    color: #fff;
    font-weight: 600;
}

tr:nth-child(even) td {
    background: #f3f6ff;
}

tr:hover td {
    background: #e0e7ff;
    transition: 0.3s;
}

/* Back button */
.back-link {
    display: inline-block;
    margin-top: 25px;
    padding: 12px 20px;
    background: #6B73FF;
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
    font-weight: 600;
    transition: background 0.3s, transform 0.2s;
}

.back-link:hover {
    background: #5a62e0;
    transform: translateY(-2px);
}
</style>
</head>
<body>

<nav>
    <div class="brand">Students Enrolled</div>
    <div>
        <a href="instructor_dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main>
<h1>Students Enrolled in: <?= htmlspecialchars($course['title']) ?></h1>

<?php if (empty($students)): ?>
    <p style="text-align:center; font-size:16px;">No students enrolled yet.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Progress (%)</th>
            <?php foreach ($quizzes as $quiz): ?>
                <th><?= htmlspecialchars($quiz['title']) ?> (Quiz)</th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td><?= htmlspecialchars($s['email']) ?></td>
                <td><?= $s['progress_percent'] ?? 0 ?></td>
                <?php foreach ($quizzes as $quiz): ?>
                    <td><?= $quizMarks[$s['id']][$quiz['id']] ?? '-' ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<a class="back-link" href="ins-dashboard">&larr; Back to Course</a>
</main>

</body>
</html>
