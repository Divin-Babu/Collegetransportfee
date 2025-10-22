<?php
// server/api/auth.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/User.php';

$userObj = new User($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($username) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Username and password are required'], 400);
    }

    $verified = $userObj->verifyPassword($username, $password);
    if ($verified) {
        $_SESSION['user_id'] = $verified['id'];
        $_SESSION['role'] = $verified['role'];
        $_SESSION['username'] = $verified['username'];
        $_SESSION['fullname'] = $verified['fullname'];
        
        jsonResponse([
            'success' => true, 
            'message' => 'Logged in',
            'role' => $verified['role'],
            'username' => $verified['username']
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Invalid credentials'], 401);
    }
}

if ($method === 'DELETE') {
    session_unset();
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Logged out']);
}

// If neither POST nor DELETE
jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
?>