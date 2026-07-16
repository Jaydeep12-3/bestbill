<?php
// index.php - Main Application Entrypoint & Router

require_once __DIR__ . '/includes/auth.php';

// If NOT logged in, allow visiting landing page, login, or register
if (!is_logged_in()) {
    $page = $_GET['page'] ?? 'landing';
    
    if ($page === 'login') {
        require_once __DIR__ . '/login.php';
    } elseif ($page === 'register') {
        require_once __DIR__ . '/register.php';
    } else {
        require_once __DIR__ . '/pages/landing.php';
    }
    exit;
}

// If logged in, prevent visiting login/register directly
$page = $_GET['page'] ?? 'dashboard';
if ($page === 'login' || $page === 'register' || $page === 'landing') {
    header("Location: index.php?page=dashboard");
    exit;
}

// White-list of allowed authenticated pages
$allowed_pages = [
    'dashboard' => 'pages/dashboard.php',
    'billing'   => 'pages/billing.php',
    'products'  => 'pages/products.php',
    'khata'     => 'pages/khata.php',
    'sync'      => 'pages/sync.php'
];

// Check if page exists in whitelist, otherwise default to dashboard
if (!array_key_exists($page, $allowed_pages)) {
    $page = 'dashboard';
}

$page_path = $allowed_pages[$page];

// Load header, dynamic page template, and footer
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/' . $page_path;
require_once __DIR__ . '/includes/footer.php';
?>

