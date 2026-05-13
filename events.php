<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$time_filter = $_GET['time'] ?? 'all';
$location_filter = $_GET['location'] ?? 'all';

// Build the query based on filters - ONLY FROM EVENTS TABLE
$where_conditions = ["approved = TRUE"];
$params = [];

// Time filter
if ($time_filter === 'today') {
    $where_conditions[] = "DATE(date) = CURDATE()";
} elseif ($time_filter === 'future') {
    $where_conditions[] = "DATE(date) >= CURDATE()";
} else {
    // For 'all', show future and recent past events (last 30 days)
    $where_conditions[] = "DATE(date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
}

// Location filter
if ($location_filter === 'on-campus') {
    $where_conditions[] = "is_on_campus = TRUE";
} elseif ($location_filter === 'off-campus') {
    $where_conditions[] = "is_on_campus = FALSE";
}

// Build final query - ONLY FROM EVENTS TABLE
$where_sql = implode(" AND ", $where_conditions);
$events_sql = "SELECT * FROM events WHERE $where_sql ORDER BY date ASC";

try {
    $stmt = $db->prepare($events_sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Events query error: " . $e->getMessage());
    $events = [];
}
?>

<div class="container main-container fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Campus Events</h1>
        <a href="advertise.php?type=event" class="btn btn-primary">
            <i class="fas fa-plus"></i>Add Event
        </a>
    </div>

    <!-- Time Filter -->
    <div class="content-toggle mb-3">
        <a href="?time=all&location=<?php echo $location_filter; ?>"
            class="toggle-btn <?php echo $time_filter === 'all' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i>All Events
        </a>
        <a href="?time=today&location=<?php echo $location_filter; ?>"
            class="toggle-btn <?php echo $time_filter === 'today' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-day"></i>Today
        </a>
        <a href="?time=future&location=<?php echo $location_filter; ?>"
            class="toggle-btn <?php echo $time_filter === 'future' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-week"></i>Upcoming
        </a>
    </div>

    <!-- Location Filter -->
    <div class="content-toggle mb-4">
        <a href="?time=<?php echo $time_filter; ?>&location=all"
            class="toggle-btn <?php echo $location_filter === 'all' ? 'active' : ''; ?>">
            <i class="fas fa-globe"></i>All Locations
        </a>
        <a href="?time=<?php echo $time_filter; ?>&location=on-campus"
            class="toggle-btn <?php echo $location_filter === 'on-campus' ? 'active' : ''; ?>">
            <i class="fas fa-university"></i>On Campus
        </a>
        <a href="?time=<?php echo $time_filter; ?>&location=off-campus"
            class="toggle-btn <?php echo $location_filter === 'off-campus' ? 'active' : ''; ?>">
            <i class="fas fa-map-marker-alt"></i>Off Campus
        </a>
    </div>

    <!-- Events Count -->
    <div class="mb-4">
        <p class="text-muted">
            Showing <?php echo count($events); ?> event<?php echo count($events) !== 1 ? 's' : ''; ?>
            <?php if ($time_filter !== 'all'): ?>
                • <?php echo ucfirst($time_filter); ?>
            <?php endif; ?>
            <?php if ($location_filter !== 'all'): ?>
                • <?php echo ucfirst(str_replace('-', ' ', $location_filter)); ?>
            <?php endif; ?>
        </p>
    </div>

    <!-- Events List - ONLY REAL EVENTS -->
    <div id="eventsList">
        <?php if ($events): ?>
            <div class="row">
                <?php foreach ($events as $event): ?>
                    <div class="col col-md-6">
                        <div class="card position-relative mb-4">
                            <div class="position-relative">
                                <?php if (!empty($event['flyer_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($event['flyer_url']); ?>" class="card-img"
                                        alt="<?php echo htmlspecialchars($event['title']); ?>"
                                        style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/600x300/6366f1/ffffff?text=<?php echo urlencode($event['title']); ?>"
                                        class="card-img" alt="<?php echo htmlspecialchars($event['title']); ?>"
                                        style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <span
                                    class="event-badge badge <?php echo $event['is_on_campus'] ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $event['is_on_campus'] ? 'On Campus' : 'Off Campus'; ?>
                                </span>

                                <!-- Date Badge -->
                                <div class="date-badge">
                                    <div class="date-month"><?php echo date('M', strtotime($event['date'])); ?></div>
                                    <div class="date-day"><?php echo date('j', strtotime($event['date'])); ?></div>
                                </div>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                <p class="card-text"><?php echo htmlspecialchars($event['description']); ?></p>

                                <div class="event-meta mb-3">
                                    <div class="event-meta-item">
                                        <i class="fas fa-calendar text-primary"></i>
                                        <span><?php echo date('M j, Y | g:i A', strtotime($event['date'])); ?></span>
                                    </div>
                                    <div class="event-meta-item">
                                        <i class="fas fa-map-marker-alt text-primary"></i>
                                        <span><?php echo htmlspecialchars($event['venue']); ?></span>
                                    </div>
                                    <div class="event-meta-item">
                                        <i class="fas fa-user text-primary"></i>
                                        <span>Organized by: <?php echo htmlspecialchars($event['organizer']); ?></span>
                                    </div>
                                </div>

                                <?php if (!$event['is_on_campus'] && !empty($event['transport_info'])): ?>
                                    <div class="transport-info mb-3">
                                        <h4><i class="fas fa-bus"></i> Transport Information</h4>
                                        <p class="mb-0"><?php echo htmlspecialchars($event['transport_info']); ?></p>
                                    </div>
                                <?php endif; ?>

                                <div class="engagement-stats mb-3">
                                    <span><i class="fas fa-users"></i> <?php echo $event['engagement']; ?> attending</span>
                                    <span><i class="fas fa-heart"></i> <?php echo $event['engagement'] + rand(10, 50); ?>
                                        likes</span>
                                    <span><i class="fas fa-comment"></i> <?php echo rand(5, 30); ?> comments</span>
                                </div>

                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary flex-1"
                                        onclick="registerForEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')">
                                        <i class="fas fa-check-circle"></i>Register
                                    </button>
                                    <?php if (!$event['is_on_campus']): ?>
                                        <button class="btn btn-outline"
                                            onclick="showTransportInfo('<?php echo htmlspecialchars($event['transport_info']); ?>')">
                                            <i class="fas fa-bus"></i>Transport
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline"
                                        onclick="shareEvent('<?php echo htmlspecialchars($event['title']); ?>')">
                                        <i class="fas fa-share"></i>Share
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding: 3rem 0;">
                <i class="fas fa-calendar-times fa-3x text-muted mb-2"></i>
                <h3>No Events Found</h3>
                <p class="text-muted">
                    <?php if ($time_filter !== 'all' || $location_filter !== 'all'): ?>
                        Try changing your filters or<br>
                    <?php endif; ?>
                    There are no approved events to display at the moment.
                </p>
                <div class="mt-3">
                    <?php if ($time_filter !== 'all' || $location_filter !== 'all'): ?>
                        <a href="events.php" class="btn btn-primary">
                            <i class="fas fa-times"></i>Clear Filters
                        </a>
                    <?php endif; ?>
                    <a href="advertise.php?type=event" class="btn btn-outline">
                        <i class="fas fa-plus"></i>Add Event
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .date-badge {
        position: absolute;
        top: 1rem;
        left: 1rem;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 0.5rem;
        border-radius: 8px;
        text-align: center;
        min-width: 50px;
    }

    .date-month {
        font-size: 0.8rem;
        font-weight: bold;
        text-transform: uppercase;
    }

    .date-day {
        font-size: 1.2rem;
        font-weight: bold;
    }

    .transport-info {
        padding: 1rem;
        background: var(--light);
        border-radius: var(--border-radius);
        border-left: 4px solid var(--warning);
    }
</style>

<script>
    function registerForEvent(eventId, eventTitle) {
        if (confirm(`Register for: ${eventTitle}?`)) {
            // Simulate API call
            setTimeout(() => {
                alert(`✅ Successfully registered for: ${eventTitle}`);
            }, 500);
        }
    }

    function showTransportInfo(transportInfo) {
        alert(`🚌 Transport Information:\n\n${transportInfo}`);
    }

    function shareEvent(eventTitle) {
        if (navigator.share) {
            navigator.share({
                title: eventTitle,
                text: `Check out this event on Kurated!`,
                url: window.location.href,
            });
        } else {
            alert(`Share this event: ${eventTitle}`);
        }
    }
</script>

<?php include 'includes/footer.php'; ?>