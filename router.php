<?php
if (php_sapi_name() === 'cli-server') {
    $url  = parse_url($_SERVER['REQUEST_URI']);
    $file = __DIR__ . $url['path'];
    if (is_file($file)) {
        return false;
    } else {
        // Routing
        switch ($url['path']) {
            case '/register':
                include 'register.php';
                break;
            case '/login':
                include 'login.php';
                break;
            case '/ins-login':
                include 'instructor_login.php';
                break;
            case '/dashboard':
                include 'dashboard.php';
                break;
            
            case '/ins-dashboard':
                include 'instructor_dashboard.php';
                break;
            case '/courses':
                include 'courses.php';
                break;
            case '/logout':
                include 'logout.php';
                break;
            case '/lessons':
                include 'lessons.php';
                break;
            case '/view-lesson':
                include 'view_lesson.php';
                break;
            case '/quiz':
                include 'quiz.php';
                break;
            default:
                http_response_code(404);
                echo "<h1>404 Page Not Found</h1>";
                echo "<p>The page you are looking for does not exist.</p>";
                break;
        }
    }
}
