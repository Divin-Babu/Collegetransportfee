<?php
// server/classes/Payment.php
class Payment {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function create($user_id, $amount, $method, $tx_ref = null) {
        $status = 'paid'; // demo - mark as paid. In production integrate gateway.
        $stmt = $this->conn->prepare('INSERT INTO payments (user_id, amount, method, status, tx_ref) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('idsss', $user_id, $amount, $method, $status, $tx_ref);
        $stmt->execute();
        return $stmt->insert_id;
    }

    public function listByUser($user_id) {
        $stmt = $this->conn->prepare('SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public function listAll() {
        $sql = 'SELECT p.*, u.username, u.fullname FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC';
        $res = $this->conn->query($sql);
        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
}
?>    
