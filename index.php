<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Fetch approved events - FOR EVENTS TAB ONLY
$events_sql = "SELECT * FROM events WHERE approved = TRUE ORDER BY date ASC LIMIT 6";
$events = $database->fetchAll($events_sql);

// Fetch approved blogs
$blogs_sql = "SELECT b.*, u.username 
              FROM blogs b 
              JOIN users u ON b.author_id = u.id 
              WHERE b.approved = TRUE 
              ORDER BY b.id DESC LIMIT 6";
$blogs = $database->fetchAll($blogs_sql);

// Fetch approved advertisements ONLY
$adverts_sql = "SELECT a.*, u.username 
                FROM adverts a 
                JOIN users u ON a.advertiser_id = u.id 
                WHERE a.approved = TRUE AND a.category = 'food'
                ORDER BY a.created_at DESC LIMIT 6";
$adverts = $database->fetchAll($adverts_sql);
?>

<div class="container main-container fade-in">
    <!-- Hero Section -->
    <div class="hero-section">
        <h1 class="hero-title">Welcome to Kurated</h1>
        <p class="hero-subtitle">Your campus hub for events, blogs, food, transport, and more</p>
        <div class="search-box">
            <input type="text" class="search-input" placeholder="Search events, blogs, food vendors...">
            <button class="search-btn">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </div>

    <!-- Content Toggle -->
    <div class="content-toggle">
        <button class="toggle-btn active" id="eventsBtn">
            <i class="fas fa-calendar-alt"></i>Upcoming Events
        </button>
        <button class="toggle-btn" id="blogsBtn">
            <i class="fas fa-blog"></i>Latest Blogs
        </button>
        <button class="toggle-btn" id="advertsBtn">
            <i class="fas fa-bullhorn"></i>Featured Ads
        </button>
    </div>

    <!-- Events Section - ONLY REAL EVENTS -->
    <div id="eventsSection">
        <?php if ($events): ?>
            <div class="row">
                <?php foreach ($events as $event): ?>
                    <div class="col col-md-6">
                        <div class="card position-relative">
                            <span class="event-badge badge <?php echo $event['is_on_campus'] ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $event['is_on_campus'] ? 'On Campus' : 'Off Campus'; ?>
                            </span>
                            <?php if (!empty($event['flyer_url'])): ?>
                                <img src="<?php echo htmlspecialchars($event['flyer_url']); ?>" class="card-img" alt="<?php echo htmlspecialchars($event['title']); ?>">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/400x200/6366f1/ffffff?text=<?php echo urlencode($event['title']); ?>" class="card-img" alt="<?php echo htmlspecialchars($event['title']); ?>">
                            <?php endif; ?>
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                <p class="card-text"><?php echo substr($event['description'], 0, 150) . '...'; ?></p>
                                <div class="event-meta">
                                    <div class="event-meta-item">
                                        <i class="fas fa-calendar text-primary"></i>
                                        <span><?php echo date('M j, Y', strtotime($event['date'])); ?></span>
                                    </div>
                                    <div class="event-meta-item">
                                        <i class="fas fa-map-marker-alt text-primary"></i>
                                        <span><?php echo htmlspecialchars($event['venue']); ?></span>
                                    </div>
                                </div>
                                <div class="engagement-stats">
                                    <span><i class="fas fa-users"></i> <?php echo $event['engagement']; ?> engagement</span>
                                </div>
                                <a href="events.php" class="btn btn-primary mt-2">
                                    View Event
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="events.php" class="btn btn-outline">
                    <i class="fas fa-calendar"></i>View All Events
                </a>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding: 3rem 0;">
                <i class="fas fa-calendar-times fa-3x text-muted mb-2"></i>
                <h3>No events available</h3>
                <p class="text-muted">Check back later for upcoming events!</p>
                <a href="events.php" class="btn btn-primary mt-2">
                    <i class="fas fa-calendar"></i>Go to Events
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Blogs Section (Hidden by default) -->
    <div id="blogsSection" style="display: none;">
        <?php if ($blogs): ?>
            <div class="row">
                <?php foreach ($blogs as $blog): ?>
                    <div class="col col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <span class="badge badge-info mb-2"><?php echo htmlspecialchars($blog['category']); ?></span>
                                <h3 class="card-title"><?php echo htmlspecialchars($blog['title']); ?></h3>
                                <p class="card-text"><?php echo substr(strip_tags($blog['content']), 0, 100) . '...'; ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <small class="text-muted">By <?php echo htmlspecialchars($blog['username']); ?></small>
                                    <a href="blog_detail.php?id=<?php echo $blog['id']; ?>" class="btn btn-primary btn-sm">
                                        Read More
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="blogs.php" class="btn btn-outline">
                    <i class="fas fa-book-open"></i>View All Blogs
                </a>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding: 3rem 0;">
                <i class="fas fa-file-alt fa-3x text-muted mb-2"></i>
                <h3>No blog posts available</h3>
                <p class="text-muted">Be the first to write a blog post!</p>
                <a href="write_blog.php" class="btn btn-primary mt-2">
                    <i class="fas fa-edit"></i>Write First Blog
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Adverts Section (Hidden by default) - ONLY FOOD ADS, NO EVENTS! -->
    <div id="advertsSection" style="display: none;">
        <?php if ($adverts): ?>
            <div class="row">
                <?php foreach ($adverts as $advert): ?>
                    <div class="col col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge badge-success">Food Advertisement</span>
                                    <small class="text-muted">Sponsored</small>
                                </div>
                                <h3 class="card-title"><?php echo htmlspecialchars($advert['title']); ?></h3>
                                <p class="card-text"><?php echo substr($advert['description'], 0, 150) . '...'; ?></p>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <small class="text-muted">By <?php echo htmlspecialchars($advert['username']); ?></small>
                                    <a href="food.php" class="btn btn-primary btn-sm">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="food.php" class="btn btn-outline">
                    <i class="fas fa-utensils"></i>View All Food Options
                </a>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding: 3rem 0;">
                <i class="fas fa-bullhorn fa-3x text-muted mb-2"></i>
                <h3>No advertisements available</h3>
                <p class="text-muted">Check back later for featured food advertisements!</p>
                <a href="advertise.php?type=food" class="btn btn-primary mt-2">
                    <i class="fas fa-plus"></i>Create Food Ad
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Features Grid -->
    <div class="feature-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3>Events</h3>
            <p>Discover curated on and off-campus events</p>
            <a href="events.php" class="btn btn-outline btn-sm">Browse Events</a>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-utensils"></i>
            </div>
            <h3>Food</h3>
            <p>Find the best food vendors around campus</p>
            <a href="food.php" class="btn btn-outline btn-sm">Find Food</a>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-car"></i>
            </div>
            <h3>Transport</h3>
            <p>Coordinate travel with fellow students</p>
            <a href="transport.php" class="btn btn-outline btn-sm">Get Transport</a>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <i class="fas fa-blog"></i>
            </div>
            <h3>Blogs</h3>
            <p>Read and share campus experiences</p>
            <a href="blogs.php" class="btn btn-outline btn-sm">Read Blogs</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const eventsBtn = document.getElementById('eventsBtn');
    const blogsBtn = document.getElementById('blogsBtn');
    const advertsBtn = document.getElementById('advertsBtn');
    const eventsSection = document.getElementById('eventsSection');
    const blogsSection = document.getElementById('blogsSection');
    const advertsSection = document.getElementById('advertsSection');

    function showSection(sectionToShow) {
        // Hide all sections
        eventsSection.style.display = 'none';
        blogsSection.style.display = 'none';
        advertsSection.style.display = 'none';
        
        // Remove active class from all buttons
        eventsBtn.classList.remove('active');
        blogsBtn.classList.remove('active');
        advertsBtn.classList.remove('active');
        
        // Show selected section and activate its button
        sectionToShow.style.display = 'block';
    }

    eventsBtn.addEventListener('click', function() {
        showSection(eventsSection);
        eventsBtn.classList.add('active');
    });

    blogsBtn.addEventListener('click', function() {
        showSection(blogsSection);
        blogsBtn.classList.add('active');
    });

    advertsBtn.addEventListener('click', function() {
        showSection(advertsSection);
        advertsBtn.classList.add('active');
    });
});
</script>

<?php include 'includes/footer.php'; ?>