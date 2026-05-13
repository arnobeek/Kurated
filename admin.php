<?php
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

// Check if user is admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: index.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$functions = new Functions();

$tab = $_GET['tab'] ?? 'dashboard';
$action = $_GET['action'] ?? '';
$item_id = $_GET['id'] ?? '';
$item_type = $_GET['type'] ?? '';

// Handle admin actions
if ($action && $item_id && $item_type) {
    switch ($action) {
        case 'approve':
            if ($functions->approveItem($item_type, $item_id)) {
                $success = ucfirst($item_type) . " approved successfully!";

                // Send notification to user
                if ($item_type === 'blogs') {
                    $blog = $functions->getBlogAuthor($item_id);
                    if ($blog) {
                        $functions->sendNotification($blog['author_id'], "Your blog post has been approved and published!");
                    }
                } elseif ($item_type === 'adverts') {
                    $advert = $functions->getAdvertAdvertiser($item_id);
                    if ($advert) {
                        $functions->sendNotification($advert['advertiser_id'], "Your advertisement has been approved and published!");
                    }
                }
            } else {
                $error = "Failed to approve " . $item_type;
            }
            break;

        case 'reject':
            $reason = $_POST['rejection_reason'] ?? 'Does not meet community guidelines';
            if ($functions->rejectItem($item_type, $item_id, $reason)) {
                $success = ucfirst($item_type) . " rejected successfully!";

                // Send notification to user
                if ($item_type === 'blogs') {
                    $blog = $functions->getBlogAuthor($item_id);
                    if ($blog) {
                        $functions->sendNotification($blog['author_id'], "Your blog post was rejected. Reason: " . $reason);
                    }
                } elseif ($item_type === 'adverts') {
                    $advert = $functions->getAdvertAdvertiser($item_id);
                    if ($advert) {
                        $functions->sendNotification($advert['advertiser_id'], "Your advertisement was rejected. Reason: " . $reason);
                    }
                }
            } else {
                $error = "Failed to reject " . $item_type;
            }
            break;

        case 'make_admin':
            if ($functions->makeUserAdmin($item_id)) {
                $success = "User promoted to admin successfully!";
            } else {
                $error = "Failed to promote user to admin";
            }
            break;
    }
}

// Get statistics for dashboard
$stats = $functions->getStatistics();

// Get pending items for review
$pending_blogs = $functions->getPendingItems('blogs');
$pending_events = $functions->getPendingItems('events');
$pending_adverts = $functions->getPendingItems('adverts');
?>

<div class="container main-container fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Admin Dashboard</h1>
        <div class="text-muted">
            <i class="fas fa-shield-alt"></i> Administrator
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Admin Navigation -->
    <div class="content-toggle mb-4">
        <a href="?tab=dashboard" class="toggle-btn <?php echo $tab === 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>Dashboard
        </a>
        <a href="?tab=blogs" class="toggle-btn <?php echo $tab === 'blogs' ? 'active' : ''; ?>">
            <i class="fas fa-blog"></i>Blogs
            <?php if ($pending_blogs): ?>
                <span class="badge badge-danger"><?php echo count($pending_blogs); ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=events" class="toggle-btn <?php echo $tab === 'events' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-alt"></i>Events
            <?php if ($pending_events): ?>
                <span class="badge badge-danger"><?php echo count($pending_events); ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=adverts" class="toggle-btn <?php echo $tab === 'adverts' ? 'active' : ''; ?>">
            <i class="fas fa-bullhorn"></i>Adverts
            <?php if ($pending_adverts): ?>
                <span class="badge badge-danger"><?php echo count($pending_adverts); ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=users" class="toggle-btn <?php echo $tab === 'users' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>Users
        </a>
    </div>

    <!-- Dashboard Tab -->
    <?php if ($tab === 'dashboard'): ?>
        <div class="row">
            <!-- Statistics Cards -->
            <div class="col col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-users fa-2x text-primary mb-2"></i>
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p class="text-muted">Total Users</p>
                    </div>
                </div>
            </div>
            <div class="col col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-blog fa-2x text-success mb-2"></i>
                        <h3><?php echo $stats['total_blogs']; ?></h3>
                        <p class="text-muted">Total Blogs</p>
                        <small class="text-danger"><?php echo $stats['pending_blogs']; ?> pending</small>
                    </div>
                </div>
            </div>
            <div class="col col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-calendar-alt fa-2x text-warning mb-2"></i>
                        <h3><?php echo $stats['total_events']; ?></h3>
                        <p class="text-muted">Total Events</p>
                        <small class="text-danger"><?php echo $stats['pending_events']; ?> pending</small>
                    </div>
                </div>
            </div>
            <div class="col col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-bullhorn fa-2x text-info mb-2"></i>
                        <h3><?php echo $stats['total_adverts']; ?></h3>
                        <p class="text-muted">Total Adverts</p>
                        <small class="text-danger"><?php echo $stats['pending_adverts']; ?> pending</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Quick Actions</h4>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-column gap-2">
                            <a href="?tab=blogs" class="btn btn-outline text-left">
                                <i class="fas fa-blog me-2"></i>Review Blog Posts
                                <?php if ($pending_blogs): ?>
                                    <span class="badge badge-danger"
                                        style="float: right;"><?php echo count($pending_blogs); ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="?tab=events" class="btn btn-outline text-left">
                                <i class="fas fa-calendar-alt me-2"></i>Review Events
                                <?php if ($pending_events): ?>
                                    <span class="badge badge-danger"
                                        style="float: right;"><?php echo count($pending_events); ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="?tab=adverts" class="btn btn-outline text-left">
                                <i class="fas fa-bullhorn me-2"></i>Review Advertisements
                                <?php if ($pending_adverts): ?>
                                    <span class="badge badge-danger"
                                        style="float: right;"><?php echo count($pending_adverts); ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">System Info</h4>
                    </div>
                    <div class="card-body">
                        <div class="system-info">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Food Vendors:</span>
                                <strong><?php echo $stats['total_food_vendors']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Active Transport Broadcasts:</span>
                                <strong><?php echo $stats['active_broadcasts']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Administrators:</span>
                                <strong><?php echo $stats['total_admins']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Server Time:</span>
                                <strong><?php echo date('Y-m-d H:i:s'); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Blogs Tab -->
    <?php elseif ($tab === 'blogs'): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Blog Posts Pending Review</h3>
            </div>
            <div class="card-body">
                <?php if ($pending_blogs): ?>
                    <div class="row">
                        <?php foreach ($pending_blogs as $blog): ?>
                            <div class="col col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <span class="badge badge-info mb-2"><?php echo $blog['category']; ?></span>
                                        <h4><?php echo htmlspecialchars($blog['title']); ?></h4>

                                        <?php
                                        // Display blog images if available
                                        $images = !empty($blog['images']) ? json_decode($blog['images'], true) : [];
                                        if (!empty($images) && is_array($images)):
                                            ?>
                                            <div class="mb-3">
                                                <img src="uploads/<?php echo htmlspecialchars($images[0]); ?>" class="img-fluid rounded"
                                                    alt="Blog image" style="max-height: 200px;">
                                            </div>
                                        <?php endif; ?>

                                        <p class="card-text"><?php echo substr(strip_tags($blog['content']), 0, 200) . '...'; ?></p>

                                        <div class="blog-meta mb-3">
                                            <small class="text-muted">
                                                <i class="fas fa-user"></i> By <?php echo htmlspecialchars($blog['username']); ?>
                                            </small>
                                            <small class="text-muted" style="margin-left: 1rem;">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo isset($blog['created_at']) ? date('M j, Y', strtotime($blog['created_at'])) : 'Blog ID: ' . $blog['id']; ?>
                                            </small>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="?tab=blogs&action=approve&type=blogs&id=<?php echo $blog['id']; ?>"
                                                class="btn btn-success flex-1" onclick="return confirm('Approve this blog post?')">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <button type="button" class="btn btn-danger"
                                                onclick="showRejectionForm(<?php echo $blog['id']; ?>, 'blogs')">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>

                                        <!-- Rejection Form (Hidden by default) -->
                                        <div id="rejectForm-<?php echo $blog['id']; ?>" style="display: none;" class="mt-3">
                                            <form method="POST"
                                                action="?tab=blogs&action=reject&type=blogs&id=<?php echo $blog['id']; ?>">
                                                <div class="form-group">
                                                    <label for="rejection_reason" class="form-label">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason"
                                                        rows="3"
                                                        placeholder="Explain why this blog post is being rejected..."></textarea>
                                                </div>
                                                <div class="d-flex gap-2 mt-2">
                                                    <button type="submit" class="btn btn-danger flex-1">
                                                        <i class="fas fa-times"></i> Confirm Reject
                                                    </button>
                                                    <button type="button" class="btn btn-outline"
                                                        onclick="hideRejectionForm(<?php echo $blog['id']; ?>)">
                                                        Cancel
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h4>No pending blog posts</h4>
                        <p class="text-muted">All blog posts have been reviewed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Events Tab -->
    <?php elseif ($tab === 'events'): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Events Pending Review</h3>
            </div>
            <div class="card-body">
                <?php if ($pending_events): ?>
                    <div class="row">
                        <?php foreach ($pending_events as $event): ?>
                            <div class="col col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <span
                                            class="badge <?php echo $event['is_on_campus'] ? 'badge-success' : 'badge-warning'; ?> mb-2">
                                            <?php echo $event['is_on_campus'] ? 'On Campus' : 'Off Campus'; ?>
                                        </span>
                                        <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                        <p class="card-text"><?php echo $event['description']; ?></p>

                                        <div class="event-meta mb-3">
                                            <div class="d-flex align-items-center mb-1">
                                                <i class="fas fa-calendar text-primary me-2"></i>
                                                <span><?php echo date('M j, Y g:i A', strtotime($event['date'])); ?></span>
                                            </div>
                                            <div class="d-flex align-items-center mb-1">
                                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                                <span><?php echo htmlspecialchars($event['venue']); ?></span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user text-primary me-2"></i>
                                                <span>Organizer: <?php echo htmlspecialchars($event['organizer']); ?></span>
                                            </div>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="?tab=events&action=approve&type=events&id=<?php echo $event['id']; ?>"
                                                class="btn btn-success flex-1" onclick="return confirm('Approve this event?')">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <a href="?tab=events&action=reject&type=events&id=<?php echo $event['id']; ?>"
                                                class="btn btn-danger" onclick="return confirm('Reject this event?')">
                                                <i class="fas fa-times"></i> Reject
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h4>No pending events</h4>
                        <p class="text-muted">All events have been reviewed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Adverts Tab -->
    <?php elseif ($tab === 'adverts'): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Advertisements Pending Review</h3>
            </div>
            <div class="card-body">
                <?php if ($pending_adverts): ?>
                    <div class="row">
                        <?php foreach ($pending_adverts as $advert): ?>
                            <div class="col col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <span class="badge badge-info mb-2"><?php echo ucfirst($advert['category']); ?></span>
                                        <h4>Advertisement by <?php echo htmlspecialchars($advert['username']); ?></h4>

                                        <?php
                                        // Display advertisement images if available
                                        $images = !empty($advert['images']) ? json_decode($advert['images'], true) : [];
                                        if (!empty($images) && is_array($images)):
                                            ?>
                                            <div class="mb-3">
                                                <img src="uploads/<?php echo htmlspecialchars($images[0]); ?>" class="img-fluid rounded"
                                                    alt="Advertisement image" style="max-height: 200px;">
                                            </div>
                                        <?php endif; ?>

                                        <p class="card-text"><?php echo $advert['description']; ?></p>

                                        <?php if ($advert['category'] === 'event' && $advert['event_fields']): ?>
                                            <?php $event_fields = json_decode($advert['event_fields'], true); ?>
                                            <div class="event-fields mb-3 p-3 bg-light rounded">
                                                <h5>Event Details:</h5>
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-calendar text-primary me-2"></i>
                                                    <span><?php echo $event_fields['event_date'] ?? 'Not specified'; ?></span>
                                                </div>
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-clock text-primary me-2"></i>
                                                    <span><?php echo ($event_fields['event_time_from'] ?? '') . ' - ' . ($event_fields['event_time_to'] ?? ''); ?></span>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                                    <span><?php echo ucfirst($event_fields['venue'] ?? 'Not specified'); ?></span>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="d-flex gap-2">
                                            <a href="?tab=adverts&action=approve&type=adverts&id=<?php echo $advert['id']; ?>"
                                                class="btn btn-success flex-1"
                                                onclick="return confirm('Approve this advertisement?')">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <button type="button" class="btn btn-danger"
                                                onclick="showRejectionForm(<?php echo $advert['id']; ?>, 'adverts')">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>

                                        <!-- Rejection Form (Hidden by default) -->
                                        <div id="rejectForm-<?php echo $advert['id']; ?>" style="display: none;" class="mt-3">
                                            <form method="POST"
                                                action="?tab=adverts&action=reject&type=adverts&id=<?php echo $advert['id']; ?>">
                                                <div class="form-group">
                                                    <label for="rejection_reason" class="form-label">Rejection Reason</label>
                                                    <textarea class="form-control" id="rejection_reason" name="rejection_reason"
                                                        rows="3"
                                                        placeholder="Explain why this advertisement is being rejected..."></textarea>
                                                </div>
                                                <div class="d-flex gap-2 mt-2">
                                                    <button type="submit" class="btn btn-danger flex-1">
                                                        <i class="fas fa-times"></i> Confirm Reject
                                                    </button>
                                                    <button type="button" class="btn btn-outline"
                                                        onclick="hideRejectionForm(<?php echo $advert['id']; ?>)">
                                                        Cancel
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h4>No pending advertisements</h4>
                        <p class="text-muted">All advertisements have been reviewed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Users Tab -->
    <?php elseif ($tab === 'users'): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">User Management</h3>
            </div>
            <div class="card-body">
                <?php
                $users = $functions->getAllUsers();
                ?>

                <div class="table-responsive">
                    <table class="user-table">
                        <thead>
                            <tr style="background: var(--light);">
                                <th style="padding: 1rem; text-align: left;">ID</th>
                                <th style="padding: 1rem; text-align: left;">Username</th>
                                <th style="padding: 1rem; text-align: left;">Email</th>
                                <th style="padding: 1rem; text-align: left;">Gender</th>
                                <th style="padding: 1rem; text-align: left;">Residency</th>
                                <th style="padding: 1rem; text-align: left;">Role</th>
                                <th style="padding: 1rem; text-align: left;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr style="border-bottom: 1px solid var(--gray-light);">
                                    <td style="padding: 1rem;"><?php echo $user['id']; ?></td>
                                    <td style="padding: 1rem;"><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td style="padding: 1rem;"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td style="padding: 1rem;"><?php echo $user['gender']; ?></td>
                                    <td style="padding: 1rem;"><?php echo $user['residency']; ?></td>
                                    <td style="padding: 1rem;">
                                        <span class="badge <?php echo $user['is_admin'] ? 'badge-warning' : 'badge-info'; ?>">
                                            <?php echo $user['is_admin'] ? 'Admin' : 'User'; ?>
                                        </span>
                                    </td>
                                    <td style="padding: 1rem;">
                                        <div class="d-flex gap-1">
                                            <?php if (!$user['is_admin']): ?>
                                                <a href="?tab=users&action=make_admin&id=<?php echo $user['id']; ?>"
                                                    class="btn btn-sm btn-outline"
                                                    onclick="return confirm('Make this user an admin?')">
                                                    Make Admin
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">System Admin</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // Show rejection form
    function showRejectionForm(itemId, type) {
        document.getElementById('rejectForm-' + itemId).style.display = 'block';
    }

    // Hide rejection form
    function hideRejectionForm(itemId) {
        document.getElementById('rejectForm-' + itemId).style.display = 'none';
    }

    // Auto-cleanup expired broadcasts every 5 minutes
    setInterval(function () {
        fetch('includes/cleanup.php').catch(err => console.log('Cleanup failed:', err));
    }, 300000);
</script>

<?php include 'includes/footer.php'; ?>