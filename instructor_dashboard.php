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
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #6B73FF; /* Blue gradient background */
        background: linear-gradient(135deg, #6B73FF 0%, #000D33 100%);
        margin: 0;
        padding: 0;
        color: #fff;
    }

    nav {
        background: #0d0d33;
        color: #fff;
        display: flex;
        justify-content: space-between;
        padding: 15px 25px;
        align-items: center;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    nav .brand {
        font-size: 22px;
        font-weight: 600;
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

    main {
        padding: 30px 20px;
        max-width: 1000px;
        margin: auto;
    }

    h1 {
        text-align: center;
        margin-bottom: 25px;
    }

    .create-course-btn {
        display: inline-block;
        margin: 0 auto 30px auto;
        padding: 12px 25px;
        background: #6B73FF;
        color: #fff;
        text-decoration: none;
        border-radius: 12px;
        font-weight: 600;
        transition: background 0.3s, transform 0.2s;
        display: block;
        text-align: center;
        max-width: 220px;
    }

    .create-course-btn:hover {
        background: #5a62e0;
        transform: translateY(-3px);
    }

    h2 {
        margin-bottom: 20px;
        text-align: center;
    }

    .courses {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
    }

    .course-card {
        background: #fff;
        color: #0d0d33;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 25px rgba(0,0,0,0.25);
    }

    .course-card h3 {
        margin: 0 0 10px 0;
        font-size: 18px;
    }

    .course-card p {
        margin: 0 0 15px 0;
        font-weight: 500;
    }

    .course-card a {
        padding: 10px 15px;
        background: #6B73FF;
        color: #fff;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 500;
        margin-bottom: 10px;
        text-align: center;
        transition: background 0.3s, transform 0.2s;
    }

    .course-card a:hover {
        background: #5a62e0;
        transform: translateY(-2px);
    }

    .no-courses {
        text-align: center;
        font-size: 16px;
        color: #fff;
        grid-column: 1 / -1;
    }
</style>
</head>
<body>
<nav>
    <div class="brand">Dashboard</div>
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
            <div class="no-courses">You have not created any courses yet.</div>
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
