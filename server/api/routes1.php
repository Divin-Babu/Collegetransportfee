<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../classes/Route.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];

// GET - Get all active routes or specific route with stops
if ($method === 'GET') {
    $route = new Route($conn);
    
    if (isset($_GET['id'])) {
        // Get specific route with stops
        $routeId = intval($_GET['id']);
        $routeData = $route->getById($routeId);
        
        if ($routeData) {
            $routeStop = new RouteStop($conn);
            $stops = $routeStop->getByRouteId($routeId);
            $routeData['stops'] = $stops;
            jsonResponse(['success' => true, 'data' => $routeData]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Route not found'], 404);
        }
    } else {
        // Get all active routes
        $result = $route->getActive();
        $routes = [];
        while ($row = $result->fetch_assoc()) {
            $routes[] = $row;
        }
        jsonResponse(['success' => true, 'data' => $routes]);
    }
}
?>