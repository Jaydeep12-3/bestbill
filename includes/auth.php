<?php
// auth.php - Session management and authentication utility helper functions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Register a new user (shop).
 */
function register_user($username, $password, $shop_name) {
    global $pdo;
    
    $username = trim($username);
    $shop_name = trim($shop_name);
    
    if (empty($username) || empty($password) || empty($shop_name)) {
        return ['success' => false, 'message' => 'All fields are required.'];
    }
    
    if (strlen($username) < 3) {
        return ['success' => false, 'message' => 'Username must be at least 3 characters.'];
    }
    
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
    }
    
    try {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username is already taken.'];
        }
        
        // Insert new user
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, shop_name) VALUES (?, ?, ?)");
        $stmt->execute([$username, $password_hash, $shop_name]);
        
        return ['success' => true, 'message' => 'Registration successful! You can now log in.'];
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred during registration. Please try again.'];
    }
}

/**
 * Log in a user.
 */
function login_user($username, $password) {
    global $pdo;
    
    $username = trim($username);
    
    if (empty($username) || empty($password)) {
        return ['success' => false, 'message' => 'Username and password are required.'];
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Set sessions
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['shop_name'] = $user['shop_name'];
            return ['success' => true, 'message' => 'Login successful.'];
        }
        
        return ['success' => false, 'message' => 'Invalid username or password.'];
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return ['success' => false, 'message' => 'An error occurred during login.'];
    }
}

/**
 * Check if the user is currently logged in.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect user if they are not logged in.
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Redirect user to index if they are already logged in.
 */
function redirect_if_logged_in() {
    if (is_logged_in()) {
        header("Location: index.php");
        exit;
    }
}

/**
 * Get current logged in user details.
 */
function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_current_shop_name() {
    return $_SESSION['shop_name'] ?? 'Smart Shop';
}
?>
