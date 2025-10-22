<?php
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];

// GET - Get student details
// / GET - Get student details
if ($method === 'GET') {
    $stmt = $conn->prepare('SELECT s.*, u.fullname, br.route_name, br.base_amount, rs.stop_name, rs.amount as stop_amount 
                           FROM students s 
                           LEFT JOIN users u ON s.user_id = u.id
                           LEFT JOIN bus_routes br ON s.route_id = br.id 
                           LEFT JOIN route_stops rs ON s.stop_id = rs.id 
                           WHERE s.user_id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();
    jsonResponse(['success' => true, 'data' => $student]);
}


// POST - Create or Update student details
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $roll_no = $data['roll_no'] ?? '';
    $course = $data['course'] ?? '';
    $route_id = !empty($data['route_id']) ? intval($data['route_id']) : null;
    $stop_id = !empty($data['stop_id']) ? intval($data['stop_id']) : null;
    
    // Check if student record exists
    $stmt = $conn->prepare('SELECT id FROM students WHERE user_id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing record
        $stmt = $conn->prepare('UPDATE students SET roll_no = ?, course = ?, route_id = ?, stop_id = ? WHERE user_id = ?');
        $stmt->bind_param('ssiii', $roll_no, $course, $route_id, $stop_id, $_SESSION['user_id']);
    } else {
        // Insert new record
        $stmt = $conn->prepare('INSERT INTO students (user_id, roll_no, course, route_id, stop_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issii', $_SESSION['user_id'], $roll_no, $course, $route_id, $stop_id);
    }
    
    if ($stmt->execute()) {
        jsonResponse(['success' => true, 'message' => 'Student details saved successfully']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to save student details'], 500);
    }
}
?>