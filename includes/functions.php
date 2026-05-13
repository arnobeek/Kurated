<?php
require_once 'database.php';

class Functions {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Get pending items for admin review
    public function getPendingItems($type) {
        switch($type) {
            case 'blogs':
                $sql = "SELECT b.*, u.username, u.email 
                        FROM blogs b 
                        JOIN users u ON b.author_id = u.id 
                        WHERE b.approved = FALSE 
                        ORDER BY b.created_at DESC";
                break;
            
            case 'events':
                $sql = "SELECT * FROM events WHERE approved = FALSE ORDER BY date DESC";
                break;
            
            case 'adverts':
                $sql = "SELECT a.*, u.username 
                        FROM adverts a 
                        JOIN users u ON a.advertiser_id = u.id 
                        WHERE a.approved = FALSE 
                        ORDER BY a.created_at DESC";
                break;
            
            default:
                return [];
        }
        
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getPendingItems: " . $e->getMessage());
            return [];
        }
    }

    // Approve an item
    public function approveItem($type, $id) {
        try {
            $table = $type;
            $sql = "UPDATE $table SET approved = TRUE WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id]);
        } catch(PDOException $e) {
            error_log("Error in approveItem: " . $e->getMessage());
            return false;
        }
    }

    // Reject an item
    public function rejectItem($type, $id, $reason = '') {
        try {
            if ($type === 'blogs') {
                $sql = "UPDATE blogs SET approved = FALSE, rejection_reason = ? WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                return $stmt->execute([$reason, $id]);
            } else {
                $sql = "DELETE FROM $type WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                return $stmt->execute([$id]);
            }
        } catch(PDOException $e) {
            error_log("Error in rejectItem: " . $e->getMessage());
            return false;
        }
    }

    // Get statistics for admin dashboard
    public function getStatistics() {
        $stats = [];

        try {
            // User statistics
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM users");
            $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            $stmt = $this->db->query("SELECT COUNT(*) as count FROM users WHERE is_admin = TRUE");
            $stats['total_admins'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Content statistics
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM blogs");
            $stats['total_blogs'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM blogs WHERE approved = FALSE");
            $stats['pending_blogs'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM events");
            $stats['total_events'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM events WHERE approved = FALSE");
            $stats['pending_events'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM adverts");
            $stats['total_adverts'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM adverts WHERE approved = FALSE");
            $stats['pending_adverts'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM food_vendors");
            $stats['total_food_vendors'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM transport_broadcasts WHERE timestamp > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $stats['active_broadcasts'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        } catch(PDOException $e) {
            error_log("Error in getStatistics: " . $e->getMessage());
            // Set default values
            $stats = array_fill_keys([
                'total_users', 'total_admins', 'total_blogs', 'pending_blogs', 
                'total_events', 'pending_events', 'total_adverts', 'pending_adverts',
                'total_food_vendors', 'active_broadcasts'
            ], 0);
        }

        return $stats;
    }

    // Send notification to user
    public function sendNotification($user_id, $message) {
        try {
            $sql = "INSERT INTO notifications (user_id, message) VALUES (?, ?)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$user_id, $message]);
        } catch(PDOException $e) {
            error_log("Error in sendNotification: " . $e->getMessage());
            return false;
        }
    }

    // Get blog author
    public function getBlogAuthor($blog_id) {
        try {
            $sql = "SELECT author_id FROM blogs WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$blog_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getBlogAuthor: " . $e->getMessage());
            return false;
        }
    }

    // Get advert advertiser
    public function getAdvertAdvertiser($advert_id) {
        try {
            $sql = "SELECT advertiser_id FROM adverts WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$advert_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getAdvertAdvertiser: " . $e->getMessage());
            return false;
        }
    }

    // Make user admin
    public function makeUserAdmin($user_id) {
        try {
            $sql = "UPDATE users SET is_admin = TRUE WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$user_id]);
        } catch(PDOException $e) {
            error_log("Error in makeUserAdmin: " . $e->getMessage());
            return false;
        }
    }

    // Get all users
    public function getAllUsers() {
        try {
            $sql = "SELECT * FROM users ORDER BY id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getAllUsers: " . $e->getMessage());
            return [];
        }
    }

    // Clean up expired transport broadcasts
    public function cleanupExpiredBroadcasts() {
        try {
            $sql = "DELETE FROM transport_broadcasts WHERE timestamp < DATE_SUB(NOW(), INTERVAL 2 HOUR)";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error in cleanupExpiredBroadcasts: " . $e->getMessage());
            return false;
        }
    }
}

// Create global functions instance if needed elsewhere
// $functions = new Functions();
?>