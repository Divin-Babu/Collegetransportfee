<?php
class Route {
    private $conn;

    public $id;
    public $route_name;
    public $route_code;
    public $bus_number;
    public $total_distance;
    public $total_time;
    public $base_amount;
    public $status;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // Get all routes
    public function getAll() {
        $query = "SELECT * FROM bus_routes";
        $result = $this->conn->query($query);

        if ($result) {
            return $result;
        } else {
            throw new Exception("Failed to fetch routes: " . $this->conn->error);
        }
    }

    // Get active routes only
    public function getActive() {
        $query = "SELECT * FROM bus_routes WHERE status = 'active'";
        $result = $this->conn->query($query);

        if ($result) {
            return $result;
        } else {
            throw new Exception("Failed to fetch active routes: " . $this->conn->error);
        }
    }

    // Get single route by ID
    public function getById($id) {
        $query = "SELECT * FROM bus_routes WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        if ($stmt) {
            $stmt->bind_param("i", $id); // Bind the parameter
            $stmt->execute(); // Execute the statement
            $result = $stmt->get_result(); // Get the result set

            if ($result) {
                return $result->fetch_assoc(); // Fetch the row as an associative array
            } else {
                return null; // No data found
            }
        } else {
            throw new Exception("Failed to prepare statement: " . $this->conn->error);
        }
    }

    // Get route by code
    public function getByCode($code) {
        $query = "SELECT * FROM " . $this->table . " WHERE route_code = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("s", $code);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Create route
    public function create() {
        $query = "INSERT INTO bus_routes (route_name, route_code, bus_number, total_distance, total_time, base_amount, status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);

        if ($stmt) {
            $stmt->bind_param(
                "sssddds",
                $this->route_name,
                $this->route_code,
                $this->bus_number,
                $this->total_distance,
                $this->total_time,
                $this->base_amount,
                $this->status
            );

            if ($stmt->execute()) {
                $this->id = $stmt->insert_id;
                return true;
            } else {
                return false;
            }
        } else {
            throw new Exception("Failed to prepare statement: " . $this->conn->error);
        }
    }

    // Update route
    public function update() {
        $query = "UPDATE bus_routes SET route_name = ?, route_code = ?, bus_number = ?, total_distance = ?, total_time = ?, base_amount = ?, status = ? 
                  WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        if ($stmt) {
            $stmt->bind_param(
                "sssdddsi",
                $this->route_name,
                $this->route_code,
                $this->bus_number,
                $this->total_distance,
                $this->total_time,
                $this->base_amount,
                $this->status,
                $this->id
            );

            return $stmt->execute();
        } else {
            throw new Exception("Failed to prepare statement: " . $this->conn->error);
        }
    }

    // Delete route
    public function delete() {
        $query = "DELETE FROM bus_routes WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        if ($stmt) {
            $stmt->bind_param("i", $this->id);
            return $stmt->execute();
        } else {
            throw new Exception("Failed to prepare statement: " . $this->conn->error);
        }
    }

    // Get route with stops count
    public function getWithStopsCount() {
        $query = "SELECT r.*, 
                         COUNT(s.id) as stops_count 
                  FROM " . $this->table . " r 
                  LEFT JOIN route_stops s ON r.id = s.route_id 
                  GROUP BY r.id 
                  ORDER BY r.route_name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    
    // Check if route code exists (for validation)
    public function codeExists($route_code, $excludeId = null) {
        $query = "SELECT id FROM bus_routes WHERE route_code = ?";
        if ($excludeId) {
            $query .= " AND id != ?";
        }

        $stmt = $this->conn->prepare($query);

        if ($stmt) {
            if ($excludeId) {
                $stmt->bind_param("si", $route_code, $excludeId);
            } else {
                $stmt->bind_param("s", $route_code);
            }

            $stmt->execute();
            $result = $stmt->get_result();

            return $result->num_rows > 0;
        } else {
            throw new Exception("Failed to prepare statement: " . $this->conn->error);
        }
    }
}

class RouteStop {
    private $conn;
    private $table = 'route_stops';
    
    public $id;
    public $route_id;
    public $stop_name;
    public $stop_order;
    public $distance_from_start;
    public $time_from_start;
    public $amount;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    
    public function getByRouteId($routeId) {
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
    
    // Get single stop by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    // Create stop
    public function create() {
        $query = "INSERT INTO " . $this->table . " 
                  (route_id, stop_name, stop_order, distance_from_start, time_from_start, amount) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param(
            "isidid",
            $this->route_id,
            $this->stop_name,
            $this->stop_order,
            $this->distance_from_start,
            $this->time_from_start,
            $this->amount
        );
        
        if ($stmt->execute()) {
            $this->id = $this->conn->insert_id;
            return true;
        }
        return false;
    }
    
    // Update stop
    public function update() {
        $query = "UPDATE " . $this->table . " 
                  SET route_id = ?, 
                      stop_name = ?, 
                      stop_order = ?, 
                      distance_from_start = ?, 
                      time_from_start = ?, 
                      amount = ?
                  WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param(
            "isididi",
            $this->route_id,
            $this->stop_name,
            $this->stop_order,
            $this->distance_from_start,
            $this->time_from_start,
            $this->amount,
            $this->id
        );
        
        return $stmt->execute();
    }
    
    // Delete stop
    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $this->id);
        return $stmt->execute();
    }
    
    // Check if stop order exists for route (for validation)
    public function orderExists($routeId, $order, $excludeId = null) {
        if ($excludeId) {
            $query = "SELECT id FROM " . $this->table . " 
                      WHERE route_id = ? AND stop_order = ? AND id != ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("iii", $routeId, $order, $excludeId);
        } else {
            $query = "SELECT id FROM " . $this->table . " 
                      WHERE route_id = ? AND stop_order = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ii", $routeId, $order);
        }
        
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }
    
    // Get stops count for a route
    public function getCountByRoute($routeId) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE route_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("i", $routeId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'];
    }
}
?>