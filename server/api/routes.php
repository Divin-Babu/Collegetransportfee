<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config.php';
require_once '../classes/Route.php';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$route = new Route($conn);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($route);
            break;
        
        case 'POST':
            handlePost($route);
            break;
        
        case 'PUT':
            handlePut($route);
            break;
        
        case 'DELETE':
            handleDelete($route);
            break;
        
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Method not allowed'
            ]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

function handleGet($route) {
    // Check if specific route ID is requested
    if (isset($_GET['id'])) {
        $routeData = $route->getById($_GET['id']);
        
        if ($routeData) {
            echo json_encode([
                'success' => true,
                'data' => $routeData
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Route not found'
            ]);
        }
        return;
    }
    
    // Check if only active routes are requested
    if (isset($_GET['active']) && $_GET['active'] === 'true') {
        $stmt = $route->getActive();
    } else {
        // Get all routes
        $stmt = $route->getAll();
    }
    
    $routes = [];
    while ($row = $stmt->fetch_assoc()) {
        $routes[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $routes,
        'count' => count($routes)
    ]);
}

function handlePost($route) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate required fields
    if (empty($data['route_name']) || empty($data['route_code']) || 
        !isset($data['base_amount']) || empty($data['status'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: route_name, route_code, base_amount, status'
        ]);
        return;
    }
    
    // Check if route code already exists
    if ($route->codeExists($data['route_code'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Route code already exists'
        ]);
        return;
    }
    
    // Set route properties
    $route->route_name = trim($data['route_name']);
    $route->route_code = trim($data['route_code']);
    $route->bus_number = isset($data['bus_number']) ? trim($data['bus_number']) : null;
    $route->total_distance = isset($data['total_distance']) ? floatval($data['total_distance']) : 0;
    $route->total_time = isset($data['total_time']) ? intval($data['total_time']) : 0;
    $route->base_amount = floatval($data['base_amount']);
    $route->status = $data['status'];
    
    // Validate status
    if (!in_array($route->status, ['active', 'inactive'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status. Must be active or inactive'
        ]);
        return;
    }
    
    // Create route
    if ($route->create()) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Route created successfully',
            'data' => [
                'id' => $route->id,
                'route_name' => $route->route_name,
                'route_code' => $route->route_code
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create route'
        ]);
    }
}

function handlePut($route) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate required fields
    if (empty($data['id']) || empty($data['route_name']) || 
        empty($data['route_code']) || !isset($data['base_amount']) || 
        empty($data['status'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: id, route_name, route_code, base_amount, status'
        ]);
        return;
    }
    
    // Check if route exists
    $existingRoute = $route->getById($data['id']);
    if (!$existingRoute) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Route not found'
        ]);
        return;
    }
    
    // Check if route code already exists (excluding current route)
    if ($route->codeExists($data['route_code'], $data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Route code already exists'
        ]);
        return;
    }
    
    // Set route properties
    $route->id = intval($data['id']);
    $route->route_name = trim($data['route_name']);
    $route->route_code = trim($data['route_code']);
    $route->bus_number = isset($data['bus_number']) ? trim($data['bus_number']) : null;
    $route->total_distance = isset($data['total_distance']) ? floatval($data['total_distance']) : 0;
    $route->total_time = isset($data['total_time']) ? intval($data['total_time']) : 0;
    $route->base_amount = floatval($data['base_amount']);
    $route->status = $data['status'];
    
    // Validate status
    if (!in_array($route->status, ['active', 'inactive'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid status. Must be active or inactive'
        ]);
        return;
    }
    
    // Update route
    if ($route->update()) {
        echo json_encode([
            'success' => true,
            'message' => 'Route updated successfully',
            'data' => [
                'id' => $route->id,
                'route_name' => $route->route_name,
                'route_code' => $route->route_code
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update route'
        ]);
    }
}

function handleDelete($route) {
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Route ID is required'
        ]);
        return;
    }
    
    $routeId = intval($_GET['id']);
    
    // Check if route exists
    $existingRoute = $route->getById($routeId);
    if (!$existingRoute) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Route not found'
        ]);
        return;
    }
    
    // Delete route
    $route->id = $routeId;
    if ($route->delete()) {
        echo json_encode([
            'success' => true,
            'message' => 'Route deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete route'
        ]);
    }
}
?>