<?php
// Start session at the very beginning
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kurated - Campus Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-compass"></i>
                Kurated
            </a>
            
            <ul class="navbar-nav">
                <li><a class="nav-link" href="index.php">Home</a></li>
                <li><a class="nav-link" href="events.php">Events</a></li>
                <li><a class="nav-link" href="advertise.php">Advertise</a></li>
                <li><a class="nav-link" href="food.php">Food</a></li>
                <li><a class="nav-link" href="blogs.php">Blogs</a></li>
                <li><a class="nav-link" href="transport.php">Transport</a></li>
                <li><a class="nav-link" href="profile.php">Profile</a></li>
                <?php if(isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                    <li><a class="nav-link" href="admin.php">Admin</a></li>
                <?php endif; ?>
            </ul>
            
            <div class="navbar-actions">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="nav-link">
                        <i class="fas fa-user-circle"></i>
                        <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </span>
                    <a href="logout.php" class="nav-link">  <!-- Fixed link -->
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">
                        <i class="fas fa-sign-in-alt"></i>
                        Login
                    </a>
                    <a href="register.php" class="nav-link">
                        <i class="fas fa-user-plus"></i>
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>