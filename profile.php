<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

$user = $auth->getCurrentUser();
$success = '';
$error = '';

if ($_POST && $auth->isLoggedIn()) {
    $email = $_POST['email'] ?? '';
    $username = $_POST['username'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $residency = $_POST['residency'] ?? '';
    $whatsapp = $_POST['whatsapp'] ?? '';
    
    // Update user profile
    $sql = "UPDATE users SET email = ?, username = ?, gender = ?, residency = ?, whatsapp = ? WHERE id = ?";
    $stmt = $db->prepare($sql);
    
    if ($stmt->execute([$email, $username, $gender, $residency, $whatsapp, $_SESSION['user_id']])) {
        $success = "Profile updated successfully!";
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $user = $auth->getCurrentUser(); // Refresh user data
    } else {
        $error = "Failed to update profile. Please try again.";
    }
}
?>

<div class="container main-container fade-in">
    <?php if (!$auth->isLoggedIn()): ?>
        <!-- Login/Register Section for non-logged in users -->
        <div class="row justify-content-center">
            <div class="col col-md-8">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-user-circle fa-4x text-primary mb-3"></i>
                        <h2>Welcome to Kurated</h2>
                        <p class="text-muted mb-4">Login or register to access all features</p>
                        
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i>Login
                            </a>
                            <a href="register.php" class="btn btn-outline">
                                <i class="fas fa-user-plus"></i>Register
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Profile Section for logged in users -->
        <div class="row">
            <div class="col col-md-4">
                <!-- Profile Sidebar -->
                <div class="card">
                    <div class="card-body text-center">
                        <div class="user-avatar mb-3">
                            <i class="fas fa-user-circle fa-5x text-primary"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                        
                        <div class="user-stats mt-4">
                            <div class="d-flex justify-content-around text-center">
                                <div>
                                    <h4>12</h4>
                                    <small class="text-muted">Events</small>
                                </div>
                                <div>
                                    <h4>5</h4>
                                    <small class="text-muted">Blogs</small>
                                </div>
                                <div>
                                    <h4>23</h4>
                                    <small class="text-muted">Likes</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h4 class="mb-3">Quick Actions</h4>
                        <div class="d-flex flex-column gap-2">
                            <a href="write_blog.php" class="btn btn-outline">
                                <i class="fas fa-edit"></i>Write Blog
                            </a>
                            <a href="advertise.php" class="btn btn-outline">
                                <i class="fas fa-bullhorn"></i>Create Advert
                            </a>
                            <a href="transport.php" class="btn btn-outline">
                                <i class="fas fa-car"></i>Find Transport
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col col-md-8">
                <!-- Profile Form -->
                <div class="card">
                    <div class="card-body">
                        <h2 class="mb-4">Profile Settings</h2>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col col-md-4">
                                    <div class="form-group">
                                        <label for="gender" class="form-label">Gender</label>
                                        <select class="form-control" id="gender" name="gender" required>
                                            <option value="Male" <?php echo $user['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo $user['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                            <option value="Other" <?php echo $user['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col col-md-4">
                                    <div class="form-group">
                                        <label for="residency" class="form-label">Residency Status</label>
                                        <select class="form-control" id="residency" name="residency" required>
                                            <option value="On-campus" <?php echo $user['residency'] === 'On-campus' ? 'selected' : ''; ?>>On-campus</option>
                                            <option value="Off-campus" <?php echo $user['residency'] === 'Off-campus' ? 'selected' : ''; ?>>Off-campus</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col col-md-4">
                                    <div class="form-group">
                                        <label for="whatsapp" class="form-label">WhatsApp Number</label>
                                        <input type="text" class="form-control" id="whatsapp" name="whatsapp" 
                                               value="<?php echo htmlspecialchars($user['whatsapp']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>Update Profile
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Notifications Section -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="mb-0">Notifications</h4>
                            <button class="btn btn-sm btn-outline">
                                <i class="fas fa-cog"></i>Settings
                            </button>
                        </div>
                        
                        <div class="notifications-list">
                            <div class="notification-item p-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1">Blog Post Published</h5>
                                        <p class="mb-1">Your blog "The Future of AI" has been published</p>
                                        <small class="text-muted">2 hours ago</small>
                                    </div>
                                    <span class="badge badge-success">New</span>
                                </div>
                            </div>
                            
                            <div class="notification-item p-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1">Event Reminder</h5>
                                        <p class="mb-1">DEV FEST 2025 starts in 3 days</p>
                                        <small class="text-muted">1 day ago</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="notification-item p-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1">Transport Pair Approved</h5>
                                        <p class="mb-1">Your transport pair request has been approved</p>
                                        <small class="text-muted">3 days ago</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>