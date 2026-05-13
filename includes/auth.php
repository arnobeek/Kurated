<?php
require_once 'database.php';

class Auth {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Register new user
    public function register($email, $username, $password, $gender, $residency, $whatsapp) {
        // Check if user already exists
        $check_sql = "SELECT id FROM users WHERE email = ? OR username = ?";
        $check_stmt = $this->db->prepare($check_sql);
        $check_stmt->execute([$email, $username]);
        
        if ($check_stmt->rowCount() > 0) {
            return false; // User already exists
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $sql = "INSERT INTO users (email, username, password, gender, residency, whatsapp) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        
        if ($stmt->execute([$email, $username, $hashed_password, $gender, $residency, $whatsapp])) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    // Login user
    public function login($email, $password) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = $user['is_admin'];
            return true;
        }
        return false;
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    // Check if user is admin
    public function isAdmin() {
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
    }

    // Logout user
    public function logout() {
        session_destroy();
        header("Location: login.php");
        exit;
    }

    // Get current user data
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return false;
        
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Create global auth instance
$auth = new Auth();
?>