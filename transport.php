<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Fetch active transport broadcasts
$sql = "SELECT tb.*, u.username, u.gender, u.whatsapp 
        FROM transport_broadcasts tb 
        JOIN users u ON tb.user_id = u.id 
        WHERE tb.timestamp > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ORDER BY tb.timestamp DESC";
$broadcasts = $database->fetchAll($sql);

// Sample Jaj contacts (in real app, this would be from database)
$jaj_contacts = [
    ['name' => 'Ali Rider', 'stage' => 'Main Gate', 'phone' => '+255123456789'],
    ['name' => 'Sarah Driver', 'stage' => 'Campus Center', 'phone' => '+255987654321'],
    ['name' => 'John Biker', 'stage' => 'North Gate', 'phone' => '+255555555555'],
    ['name' => 'Emma Rider', 'stage' => 'Main Gate', 'phone' => '+255111111111'],
];
?>

<div class="container main-container fade-in">
    <h1 class="mb-4">Transport Coordination</h1>

    <!-- Transport Toggle -->
    <div class="content-toggle mb-4">
        <button class="toggle-btn active" id="pairingBtn">
            <i class="fas fa-users"></i>Jaj Pairing
        </button>
        <button class="toggle-btn" id="contactsBtn">
            <i class="fas fa-address-book"></i>Get Jaj Contact
        </button>
    </div>

    <!-- Jaj Pairing Section -->
    <div id="pairingSection">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Find Travel Partners</h2>
            <?php if ($auth->isLoggedIn()): ?>
                <button class="btn btn-primary" onclick="showBroadcastForm()">
                    <i class="fas fa-bullhorn"></i>Broadcast Trip
                </button>
            <?php endif; ?>
        </div>

        <?php if (!$auth->isLoggedIn()): ?>
            <div class="alert alert-info mb-4">
                <a href="login.php" class="text-primary">Login</a> to broadcast your trip or pair with others
            </div>
        <?php endif; ?>

        <!-- Broadcast Form (Hidden by default) -->
        <div id="broadcastForm" style="display: none;" class="card mb-4">
            <div class="card-body">
                <h3 class="mb-3">Broadcast Your Trip</h3>
                <form id="tripForm">
                    <div class="row">
                        <div class="col col-md-6">
                            <div class="form-group">
                                <label for="currentLocation" class="form-label">Current Location</label>
                                <select class="form-control" id="currentLocation" name="currentLocation" required>
                                    <option value="">Select Location</option>
                                    <option value="Main Gate">Main Gate</option>
                                    <option value="Campus Center">Campus Center</option>
                                    <option value="North Gate">North Gate</option>
                                    <option value="Library">Library</option>
                                    <option value="Sports Complex">Sports Complex</option>
                                    <option value="Other">Other (Specify in comments)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col col-md-6">
                            <div class="form-group">
                                <label for="destination" class="form-label">Destination</label>
                                <select class="form-control" id="destination" name="destination" required>
                                    <option value="">Select Destination</option>
                                    <option value="City Center">City Center</option>
                                    <option value="Shopping Mall">Shopping Mall</option>
                                    <option value="Bus Station">Bus Station</option>
                                    <option value="Airport">Airport</option>
                                    <option value="Other">Other (Specify in comments)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="leavingIn" class="form-label">Leaving In (minutes)</label>
                        <input type="number" class="form-control" id="leavingIn" name="leavingIn" 
                               min="5" max="120" value="15" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tripComments" class="form-label">Additional Comments</label>
                        <textarea class="form-control" id="tripComments" name="tripComments" 
                                  placeholder="Any additional details..."></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1">
                            <i class="fas fa-paper-plane"></i>Start Broadcast
                        </button>
                        <button type="button" class="btn btn-outline" onclick="hideBroadcastForm()">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ready to Pair List -->
        <h3 class="mb-3">Ready to Pair</h3>
        <?php if ($broadcasts): ?>
            <div class="row">
                <?php foreach ($broadcasts as $broadcast): ?>
                    <div class="col col-md-6">
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h4 class="mb-1"><?php echo htmlspecialchars($broadcast['username']); ?></h4>
                                        <div class="text-muted">
                                            <small>
                                                <i class="fas fa-<?php echo strtolower($broadcast['gender']) === 'female' ? 'venus' : 'mars'; ?>"></i>
                                                <?php echo $broadcast['gender']; ?>
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge badge-warning">Leaving soon</span>
                                </div>
                                
                                <div class="trip-info mb-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                        <span>From: <?php echo htmlspecialchars(json_decode($broadcast['trip_info'])->currentLocation ?? 'Unknown'); ?></span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-flag text-primary me-2"></i>
                                        <span>To: <?php echo htmlspecialchars(json_decode($broadcast['trip_info'])->destination ?? 'Unknown'); ?></span>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <?php if ($auth->isLoggedIn() && $broadcast['user_id'] != $_SESSION['user_id']): ?>
                                        <button class="btn btn-primary flex-1" 
                                                onclick="requestPair(<?php echo $broadcast['id']; ?>)"
                                                id="pairBtn-<?php echo $broadcast['id']; ?>">
                                            <i class="fas fa-handshake"></i>Pair
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($broadcast['whatsapp']): ?>
                                        <a href="https://wa.me/<?php echo $broadcast['whatsapp']; ?>" 
                                           target="_blank" class="btn btn-success">
                                            <i class="fab fa-whatsapp"></i>Call
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding: 2rem 0;">
                <i class="fas fa-users fa-3x text-muted mb-2"></i>
                <h4>No active trip broadcasts</h4>
                <p class="text-muted">Be the first to broadcast your trip!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Jaj Contacts Section -->
    <div id="contactsSection" style="display: none;">
        <h2 class="mb-4">Jaj Contacts by Stage</h2>
        
        <?php
        $stages = array_unique(array_column($jaj_contacts, 'stage'));
        foreach ($stages as $stage): 
        ?>
            <div class="mb-4">
                <h3 class="mb-3"><?php echo $stage; ?></h3>
                <div class="row">
                    <?php 
                    $stage_contacts = array_filter($jaj_contacts, function($contact) use ($stage) {
                        return $contact['stage'] === $stage;
                    });
                    
                    foreach ($stage_contacts as $contact): 
                    ?>
                        <div class="col col-md-6">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h4 class="mb-1"><?php echo $contact['name']; ?></h4>
                                            <small class="text-muted"><?php echo $contact['stage']; ?></small>
                                        </div>
                                        <a href="tel:<?php echo $contact['phone']; ?>" 
                                           class="btn btn-primary"
                                           onclick="disableCallButton(this, '<?php echo $contact['name']; ?>')">
                                            <i class="fas fa-phone"></i> Call
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
// Toggle between pairing and contacts
document.getElementById('pairingBtn').addEventListener('click', function() {
    document.getElementById('pairingSection').style.display = 'block';
    document.getElementById('contactsSection').style.display = 'none';
    this.classList.add('active');
    document.getElementById('contactsBtn').classList.remove('active');
});

document.getElementById('contactsBtn').addEventListener('click', function() {
    document.getElementById('pairingSection').style.display = 'none';
    document.getElementById('contactsSection').style.display = 'block';
    this.classList.add('active');
    document.getElementById('pairingBtn').classList.remove('active');
});

// Broadcast form functions
function showBroadcastForm() {
    document.getElementById('broadcastForm').style.display = 'block';
}

function hideBroadcastForm() {
    document.getElementById('broadcastForm').style.display = 'none';
}

// Handle broadcast form submission
document.getElementById('tripForm').addEventListener('submit', function(e) {
    e.preventDefault();
    alert('Trip broadcast started! (In a real app, this would save to database)');
    hideBroadcastForm();
});

// Pairing functionality
function requestPair(broadcastId) {
    const pairBtn = document.getElementById(`pairBtn-${broadcastId}`);
    pairBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> In review...';
    pairBtn.disabled = true;
    
    setTimeout(() => {
        alert('Pair request sent! You will be notified when the broadcast owner responds.');
    }, 1000);
}

// Disable call button after click
function disableCallButton(button, riderName) {
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calling...';
    button.disabled = true;
    
    setTimeout(() => {
        button.innerHTML = '<i class="fas fa-phone"></i> Call';
        button.disabled = false;
        // Move this contact to bottom in real app
        alert(`Called ${riderName}. This rider will be moved to bottom of list.`);
    }, 2000);
}
</script>

<?php include 'includes/footer.php'; ?>