CREATE DATABASE IF NOT EXISTS college_transport;
USE college_transport;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  fullname VARCHAR(150) NOT NULL,
  email VARCHAR(150) DEFAULT NULL,
  role ENUM('student','admin') DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bus_routes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  route_name VARCHAR(100) NOT NULL,
  route_code VARCHAR(50) NOT NULL UNIQUE,
  bus_number VARCHAR(50),
  total_distance DECIMAL(10,2) DEFAULT 0,
  total_time INT DEFAULT 0 COMMENT 'Time in minutes',
  base_amount DECIMAL(10,2) NOT NULL,
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS route_stops (
  id INT AUTO_INCREMENT PRIMARY KEY,
  route_id INT NOT NULL,
  stop_name VARCHAR(150) NOT NULL,
  stop_order INT NOT NULL,
  distance_from_start DECIMAL(10,2) DEFAULT 0 COMMENT 'Distance in KM',
  time_from_start INT DEFAULT 0 COMMENT 'Time in minutes',
  amount DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (route_id) REFERENCES bus_routes(id) ON DELETE CASCADE,
  UNIQUE KEY unique_route_stop (route_id, stop_order)
);

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  roll_no VARCHAR(50) NOT NULL,
  course VARCHAR(100),
  route_id INT DEFAULT NULL,
  stop_id INT DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (route_id) REFERENCES bus_routes(id) ON DELETE SET NULL,
  FOREIGN KEY (stop_id) REFERENCES route_stops(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method VARCHAR(50) NOT NULL,
  status ENUM('pending','paid','failed') DEFAULT 'pending',
  tx_ref VARCHAR(150) DEFAULT NULL,
  route_id INT DEFAULT NULL,
  stop_id INT DEFAULT NULL,
  payment_period VARCHAR(50) DEFAULT NULL COMMENT 'e.g., January 2025, Semester 1',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (route_id) REFERENCES bus_routes(id) ON DELETE SET NULL,
  FOREIGN KEY (stop_id) REFERENCES route_stops(id) ON DELETE SET NULL
);

-- Insert sample routes
INSERT INTO bus_routes (route_name, route_code, bus_number, total_distance, total_time, base_amount, status) VALUES
('North Campus Route', 'NC-01', 'RJ14-AB-1234', 15.5, 45, 1000.00, 'active'),
('South Campus Route', 'SC-01', 'RJ14-CD-5678', 12.0, 35, 800.00, 'active'),
('East Campus Route', 'EC-01', 'RJ14-EF-9012', 18.0, 50, 1200.00, 'active');

-- Insert sample stops for North Campus Route (route_id = 1)
INSERT INTO route_stops (route_id, stop_name, stop_order, distance_from_start, time_from_start, amount) VALUES
(1, 'Railway Station', 1, 0.0, 0, 1000.00),
(1, 'City Mall', 2, 3.5, 10, 900.00),
(1, 'Government Hospital', 3, 7.0, 20, 800.00),
(1, 'Municipal Garden', 4, 10.5, 30, 700.00),
(1, 'College Main Gate', 5, 15.5, 45, 500.00);

-- Insert sample stops for South Campus Route (route_id = 2)
INSERT INTO route_stops (route_id, stop_name, stop_order, distance_from_start, time_from_start, amount) VALUES
(2, 'Bus Stand', 1, 0.0, 0, 800.00),
(2, 'Market Square', 2, 4.0, 12, 700.00),
(2, 'Sports Complex', 3, 8.0, 25, 600.00),
(2, 'College Main Gate', 4, 12.0, 35, 500.00);

-- Insert sample stops for East Campus Route (route_id = 3)
INSERT INTO route_stops (route_id, stop_name, stop_order, distance_from_start, time_from_start, amount) VALUES
(3, 'Airport Road', 1, 0.0, 0, 1200.00),
(3, 'Tech Park', 2, 5.0, 15, 1100.00),
(3, 'Shopping Mall', 3, 10.0, 30, 900.00),
(3, 'Residential Area', 4, 14.0, 40, 700.00),
(3, 'College Main Gate', 5, 18.0, 50, 500.00);