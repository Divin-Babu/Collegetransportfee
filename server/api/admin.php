<?php
// server/api/admin.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/Payment.php';

// Check if user is authenticated
if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

// Check if user has admin role
if ($_SESSION['role'] !== 'admin') {
    jsonResponse(['success' => false, 'message' => 'Unauthorized access'], 403);
}

$paymentObj = new Payment($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get all payments with user information
    $data = $paymentObj->listAll();
    jsonResponse(['success' => true, 'data' => $data]);
}

// Additional admin functions can be added here
// For example: update payment status, delete payments, generate reports, etc.

if ($method === 'PUT') {
    // Update payment status (example for future enhancement)
    $data = json_decode(file_get_contents('php://input'), true);
    $paymentId = $data['payment_id'] ?? 0;
    $newStatus = $data['status'] ?? '';
    
    // Add validation and update logic here
    jsonResponse(['success' => false, 'message' => 'Not implemented yet'], 501);
}
?>