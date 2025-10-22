<?php
// Simple registration endpoint to create first users (for testing)
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/User.php';

$userObj = new User($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? null;
$password = $data['password'] ?? null;
$fullname = $data['fullname'] ?? null;
$email = $data['email'] ?? null;

if (!$username || !$password || !$fullname) {
    jsonResponse(['success' => false, 'message' => 'Missing fields'], 400);
}

// Note: For production, add checks for existing username and validations
$id = $userObj->createUser($username, $password, $fullname, $email, 'student');
jsonResponse(['success' => true, 'user_id' => $id]);
?>    
