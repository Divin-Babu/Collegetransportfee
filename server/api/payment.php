<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/Payment.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

$paymentObj = new Payment($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $data = $paymentObj->listByUser($_SESSION['user_id']);
    jsonResponse(['success' => true, 'data' => $data]);
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $amount = floatval($data['amount'] ?? 0);
    $methodName = $data['method'] ?? 'razorpay';
    $route_id = !empty($data['route_id']) ? intval($data['route_id']) : null;
    $stop_id = !empty($data['stop_id']) ? intval($data['stop_id']) : null;
    $payment_period = $data['payment_period'] ?? null;
    $razorpay_payment_id = $data['razorpay_payment_id'] ?? null;
    $razorpay_order_id = $data['razorpay_order_id'] ?? null;
    $razorpay_signature = $data['razorpay_signature'] ?? null;
    
    // Verify Razorpay signature if provided
    $status = 'paid';
    $tx_ref = $razorpay_payment_id ?? 'TX' . time();
    
    // In production, verify the signature here
    // For now, we'll accept the payment
    
    $stmt = $conn->prepare('INSERT INTO payments (user_id, amount, method, status, tx_ref, payment_period) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('idssss', $_SESSION['user_id'], $amount, $methodName, $status, $tx_ref, $payment_period);
    
    if ($stmt->execute()) {
        $payment_id = $stmt->insert_id;
        jsonResponse(['success' => true, 'payment_id' => $payment_id, 'message' => 'Payment successful']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Payment failed'], 500);
    }
}

if ($method === 'PUT') {
    // Update payment status (for pending payments)
    $data = json_decode(file_get_contents('php://input'), true);
    $payment_id = intval($data['payment_id'] ?? 0);
    $status = $data['status'] ?? 'failed';
    $tx_ref = $data['tx_ref'] ?? null;
    
    $stmt = $conn->prepare('UPDATE payments SET status = ?, tx_ref = ? WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ssii', $status, $tx_ref, $payment_id, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        jsonResponse(['success' => true, 'message' => 'Payment updated']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Update failed'], 500);
    }
}
?>