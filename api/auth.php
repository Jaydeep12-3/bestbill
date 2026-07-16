<?php
// auth.php - AJAX endpoint for user authentication login/register
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Fallback to standard $_POST if JSON payload is empty
if (!$input) {
    $input = $_POST;
}

$action = $input['action'] ?? '';

if ($action === 'login') {
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    
    $res = login_user($username, $password);
    echo json_encode($res);
    exit;
} 

if ($action === 'register') {
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    $shop_name = $input['shop_name'] ?? '';
    
    $res = register_user($username, $password, $shop_name);
    echo json_encode($res);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action request.']);
exit;
?>
