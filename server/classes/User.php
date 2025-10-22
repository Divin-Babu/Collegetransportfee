<?php
// server/classes/User.php
class User {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function findByUsername($username) {
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function findById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function verifyPassword($username, $password) {
        $user = $this->findByUsername($username);
        if (!$user) return false;
        return password_verify($password, $user['password_hash']) ? $user : false;
    }

    public function createUser($username, $password, $fullname, $email = null, $role = 'student') {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare('INSERT INTO users (username, password_hash, fullname, email, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $username, $hash, $fullname, $email, $role);
        $stmt->execute();
        return $stmt->insert_id;
    }
}
?>    
