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

$stop = new RouteStop($conn);

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($stop);
            break;
        
        case 'POST':
            handlePost($stop);
            break;
        
        case 'PUT':
            handlePut($stop);
            break;
        
        case 'DELETE':
            handleDelete($stop);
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

function handleGet($stop) {
    // Check if specific stop ID is requested
    if (isset($_GET['id'])) {
        $stopData = $stop->getById($_GET['id']);
        
        if ($stopData) {
            echo json_encode([
                'success' => true,
                'data' => $stopData
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Stop not found'
            ]);
        }
        return;
    }
    
    // Check if route_id is provided
    if (!isset($_GET['route_id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Route ID is required'
        ]);
        return;
    }
    
    $routeId = intval($_GET['route_id']);
    
    // Get all stops for the route
    $stops = $stop->getByRouteId($routeId);
    
    echo json_encode([
        'success' => true,
        'data' => $stops,
        'count' => count($stops) // Count the number of stops
    ]);
}

function handlePost($stop) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate required fields
    if (empty($data['route_id']) || empty($data['stop_name']) || 
        empty($data['stop_order']) || !isset($data['amount'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: route_id, stop_name, stop_order, amount'
        ]);
        return;
    }
    
    // Validate stop order is positive
    if (intval($data['stop_order']) < 1) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Stop order must be a positive number'
        ]);
        return;
    }
    
    // Check if stop order already exists for this route
    if ($stop->orderExists($data['route_id'], $data['stop_order'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Stop order already exists for this route'
        ]);
        return;
    }
    
    // Set stop properties
    $stop->route_id = intval($data['route_id']);
    $stop->stop_name = trim($data['stop_name']);
    $stop->stop_order = intval($data['stop_order']);
    $stop->distance_from_start = isset($data['distance_from_start']) ? floatval($data['distance_from_start']) : 0;
    $stop->time_from_start = isset($data['time_from_start']) ? intval($data['time_from_start']) : 0;
    $stop->amount = floatval($data['amount']);

    // Create stop
    if ($stop->create()) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Stop created successfully',
            'data' => [
                'id' => $stop->id,
                'route_id' => $stop->route_id,
                'stop_name' => $stop->stop_name,
                'stop_order' => $stop->stop_order
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create stop'
        ]);
    }
}

function handlePut($stop) {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Validate required fields
    if (empty($data['id']) || empty($data['route_id']) || 
        empty($data['stop_name']) || empty($data['stop_order']) || 
        !isset($data['amount'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: id, route_id, stop_name, stop_order, amount'
        ]);
        return;
    }
    
    // Check if stop exists
    $existingStop = $stop->getById($data['id']);
    if (!$existingStop) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Stop not found'
        ]);
        return;
    }
    
    // Validate stop order is positive
    if (intval($data['stop_order']) < 1) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Stop order must be a positive number'
        ]);
        return;
    }
    
    // Check if stop order already exists for this route (excluding current stop)
    if ($stop->orderExists($data['route_id'], $data['stop_order'], $data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Stop order already exists for this route'
        ]);
        return;
    }
    
    // Set stop properties
    $stop->id = intval($data['id']);
    $stop->route_id = intval($data['route_id']);
    $stop->stop_name = trim($data['stop_name']);
    $stop->stop_order = intval($data['stop_order']);
    $stop->distance_from_start = isset($data['distance_from_start']) ? floatval($data['distance_from_start']) : 0;
    $stop->time_from_start = isset($data['time_from_start']) ? intval($data['time_from_start']) : 0;
    $stop->amount = floatval($data['amount']);

    // Update stop
    if ($stop->update()) {
        echo json_encode([
            'success' => true,
            'message' => 'Stop updated successfully',
            'data' => [
                'id' => $stop->id,
                'route_id' => $stop->route_id,
                'stop_name' => $stop->stop_name,
                'stop_order' => $stop->stop_order
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update stop'
        ]);
    }
}

function handleDelete($stop) {
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Stop ID is required'
        ]);
        return;
    }
    
    $stopId = intval($_GET['id']);
    
    // Check if stop exists
    $existingStop = $stop->getById($stopId);
    if (!$existingStop) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Stop not found'
        ]);
        return;
    }
    
    // Delete stop
    $stop->id = $stopId;
    if ($stop->delete()) {
        echo json_encode([
            'success' => true,
            'message' => 'Stop deleted successfully'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete stop'
        ]);
    }
}

function getByRouteId($routeId) {
    $query = "SELECT * FROM route_stops WHERE route_id = ? ORDER BY stop_order ASC";
    $stmt = $this->conn->prepare($query);

    if ($stmt) {
        $stmt->bind_param("i", $routeId);
        $stmt->execute();
        $result = $stmt->get_result(); // Fetch the result set

        if ($result) {
            $stops = [];
            while ($row = $result->fetch_assoc()) {
                $stops[] = $row; // Add each row to the stops array
            }
            return $stops; // Return the array of stops
        } else {
            return []; // Return an empty array if no results
        }
    } else {
        throw new Exception("Failed to prepare statement: " . $this->conn->error);
    }
}
?>