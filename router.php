<?php
if (php_sapi_name() === 'cli-server') {
    $url  = parse_url($_SERVER['REQUEST_URI']);
    $file = __DIR__ . $url['path'];
    if (is_file($file)) {
        return false;
    } else {
        if ($url['path'] === '/register') {
            include 'register.php';
        } elseif ($url['path'] === '/login') {
            include 'login.php';
        } elseif ($url['path'] === '/dashboard') {
            include 'dashboard.php';
        } else {
            echo "404 Page not found";
        }
    }
}
