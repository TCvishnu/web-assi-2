<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Fetch courses by this instructor
$stmt = $pdo->prepare("SELECT * FROM courses WHERE instructor_id = ?");
$stmt->execute([$userId]);
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Instructor Dashboard</title>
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
        padding: 20px;
        max-width: 1000px;
        margin: auto;
    }

    h1 {
        margin-bottom: 25px;
    }

    .create-course-btn {
        display: inline-block;
        margin-bottom: 30px;
        padding: 10px 20px;
        background: #000;
        color: #fff;
        text-decoration: none;
        border-radius: 5px;
        font-weight: bold;
        transition: background 0.3s ease;
    }

    .create-course-btn:hover {
        background: #333;
    }

    .courses {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
    }

    .course-card {
        background: #fff;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .course-card h3 {
        margin: 0 0 10px 0;
    }

    .course-card a {
        padding: 8px 12px;
        background: #000;
        color: #fff;
        text-decoration: none;
        border-radius: 4px;
        font-weight: bold;
        margin-top: auto;
        text-align: center;
        transition: background 0.3s ease;
    }

    .course-card a:hover {
        background: #333;
    }
</style>
</head>
<body>
<nav>
    <div class="brand">Instructor Dashboard</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main>
    <h1>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
    <a class="create-course-btn" href="create_course.php">+ Create New Course</a>

    <h2>Your Courses</h2>
    <div class="courses">
        <?php if (empty($courses)): ?>
            <p>You have not created any courses yet.</p>
        <?php else: ?>
            <?php foreach ($courses as $course): ?>
                <div class="course-card">
                    <h3><?= htmlspecialchars($course['title']) ?></h3>
                    <p>Status: <?= ucfirst($course['status']) ?></p>
                    <a href="manage_course.php?course_id=<?= $course['id'] ?>">Manage Course</a>
                    <a href="course_students.php?course_id=<?= $course['id'] ?>">View Enrolled Students</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
