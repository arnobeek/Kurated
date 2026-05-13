<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Fetch food vendors
$sql = "SELECT * FROM food_vendors ORDER BY likes DESC";
$food_vendors = $database->fetchAll($sql);
?>

<div class="container main-container fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Food Vendors</h1>
        <?php if ($auth->isLoggedIn()): ?>
            <a href="advertise.php?type=food" class="btn btn-primary">
                <i class="fas fa-plus"></i>Advertise Food
            </a>
        <?php endif; ?>
    </div>

    <p class="text-muted mb-4">Discover the best food options around campus from verified vendors</p>

    <?php if ($food_vendors): ?>
        <div class="row">
            <?php foreach ($food_vendors as $vendor): ?>
                <div class="col col-md-6 col-lg-4">
                    <div class="card h-100">
                        <?php if ($vendor['flyer_url']): ?>
                            <img src="<?php echo $vendor['flyer_url']; ?>" class="card-img" alt="<?php echo htmlspecialchars($vendor['name']); ?>">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/400x300/f59e0b/ffffff?text=<?php echo urlencode($vendor['name']); ?>" 
                                 class="card-img" alt="<?php echo htmlspecialchars($vendor['name']); ?>">
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <h3 class="card-title"><?php echo htmlspecialchars($vendor['name']); ?></h3>
                            
                            <?php if ($vendor['video_url']): ?>
                                <div class="mb-3">
                                    <a href="<?php echo $vendor['video_url']; ?>" target="_blank" class="btn btn-outline btn-sm">
                                        <i class="fas fa-video"></i> Watch Video
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="engagement-stats mb-3">
                                <span><i class="fas fa-heart"></i> <?php echo $vendor['likes']; ?> likes</span>
                                <span><i class="fas fa-comment"></i> 15 comments</span>
                            </div>
                            
                            <div class="vendor-actions mt-auto">
                                <div class="d-flex gap-2 mb-3">
                                    <?php if ($vendor['whatsapp']): ?>
                                        <a href="https://wa.me/<?php echo $vendor['whatsapp']; ?>" 
                                           target="_blank" class="btn btn-success flex-1">
                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                        </a>
                                    <?php endif; ?>
                                    
                                    <button class="btn btn-outline" onclick="toggleLike(<?php echo $vendor['id']; ?>, 'food')">
                                        <i class="fas fa-heart"></i> Like
                                    </button>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline flex-1" onclick="shareItem(<?php echo $vendor['id']; ?>, 'food vendor', '<?php echo $vendor['name']; ?>')">
                                        <i class="fas fa-share"></i> Share
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center" style="padding: 3rem 0;">
            <i class="fas fa-utensils fa-3x text-muted mb-2"></i>
            <h3>No food vendors available</h3>
            <p class="text-muted">Check back later or add your food service!</p>
            <?php if ($auth->isLoggedIn()): ?>
                <a href="advertise.php?type=food" class="btn btn-primary mt-2">
                    <i class="fas fa-plus"></i>Advertise Food Service
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary mt-2">
                    <i class="fas fa-sign-in-alt"></i>Login to Advertise
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleLike(vendorId, type) {
    alert('Liked food vendor ' + vendorId + '! (In a real app, this would update the database)');
}

function shareItem(itemId, type, title) {
    if (navigator.share) {
        navigator.share({
            title: title,
            text: `Check out this ${type} on Kurated!`,
            url: window.location.href,
        });
    } else {
        alert(`Share this ${type}: ${title}`);
    }
}
</script>

<?php include 'includes/footer.php'; ?>