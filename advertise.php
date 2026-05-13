<?php
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/upload_handler.php';

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$uploadHandler = new UploadHandler();

$advert_type = $_GET['type'] ?? ''; // Default to empty, user can choose any category
$success = '';
$error = '';

if ($_POST) {
    $category = $_POST['category'] ?? '';
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $advertiser_id = $_SESSION['user_id'];

    // Event-specific fields (only if category is event)
    $event_date = $_POST['event_date'] ?? '';
    $event_time_from = $_POST['event_time_from'] ?? '';
    $event_time_to = $_POST['event_time_to'] ?? '';
    $venue = $_POST['venue'] ?? '';

    if (empty($category) || empty($title) || empty($description)) {
        $error = "Please fill in all required fields!";
    } else {
        // Handle file uploads
        $uploadedImages = [];
        $uploadErrors = [];

        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadResult = $uploadHandler->handleMultipleUploads($_FILES['images'], 'advert');
            $uploadedImages = $uploadResult['files'];
            $uploadErrors = $uploadResult['errors'];
        }

        // Handle video URL
        $videoUrl = $_POST['video'] ?? '';

        // Prepare event fields for JSON storage (only for event category)
        $event_fields = null;
        if ($category === 'event') {
            $event_fields = json_encode([
                'event_date' => $event_date,
                'event_time_from' => $event_time_from,
                'event_time_to' => $event_time_to,
                'venue' => $venue
            ]);
        }

        // Prepare images as JSON
        $imagesJson = !empty($uploadedImages) ? json_encode($uploadedImages) : null;

        // Insert into adverts table
        $sql = "INSERT INTO adverts (category, title, description, images, video, event_fields, advertiser_id, approved) 
                VALUES (?, ?, ?, ?, ?, ?, ?, FALSE)";
        $stmt = $db->prepare($sql);

        if ($stmt->execute([$category, $title, $description, $imagesJson, $videoUrl, $event_fields, $advertiser_id])) {
            $success = "Your advertisement has been submitted for review and will be published when approved!";
            if (!empty($uploadErrors)) {
                $success .= " Note: Some images failed to upload: " . implode(', ', $uploadErrors);
            }
            $_POST = []; // Clear form
        } else {
            $error = "Failed to submit advertisement. Please try again.";
            error_log("Advert insert error: " . print_r($stmt->errorInfo(), true));
        }
    }
}
?>

<div class="container main-container fade-in">
    <div class="row justify-content-center">
        <div class="col col-md-10">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-bullhorn fa-2x text-primary mb-2"></i>
                        <h2>Create Advertisement</h2>
                        <p class="text-muted">Promote your services, products, or events to the campus community</p>
                    </div>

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

                    <form method="POST" enctype="multipart/form-data">
                        <!-- Category Selection -->
                        <div class="form-group">
                            <label for="category" class="form-label">Advertisement Category *</label>
                            <select class="form-control" id="category" name="category" required
                                onchange="toggleEventFields()">
                                <option value="">Select Category</option>
                                <option value="food" <?php echo ($advert_type === 'food' || ($_POST['category'] ?? '') === 'food') ? 'selected' : ''; ?>>🍕 Food & Dining</option>
                                <option value="services" <?php echo ($_POST['category'] ?? '') === 'services' ? 'selected' : ''; ?>>🔧 Services (Printing, Hair, etc.)</option>
                                <option value="products" <?php echo ($_POST['category'] ?? '') === 'products' ? 'selected' : ''; ?>>🛍️ Products for Sale</option>
                                <option value="housing" <?php echo ($_POST['category'] ?? '') === 'housing' ? 'selected' : ''; ?>>🏠 Housing & Accommodation</option>
                                <option value="tutoring" <?php echo ($_POST['category'] ?? '') === 'tutoring' ? 'selected' : ''; ?>>📚 Tutoring & Academic Help</option>
                                <option value="event" <?php echo ($advert_type === 'event' || ($_POST['category'] ?? '') === 'event') ? 'selected' : ''; ?>>🎉 Event Promotion</option>
                                <option value="other" <?php echo ($_POST['category'] ?? '') === 'other' ? 'selected' : ''; ?>>❓ Other</option>
                            </select>
                        </div>

                        <!-- Title -->
                        <div class="form-group">
                            <label for="title" class="form-label">
                                <?php
                                $category = $_POST['category'] ?? $advert_type;
                                switch ($category) {
                                    case 'food':
                                        echo 'Food Service Name *';
                                        break;
                                    case 'services':
                                        echo 'Service Name *';
                                        break;
                                    case 'products':
                                        echo 'Product Name *';
                                        break;
                                    case 'housing':
                                        echo 'Accommodation Title *';
                                        break;
                                    case 'tutoring':
                                        echo 'Tutoring Service Name *';
                                        break;
                                    case 'event':
                                        echo 'Event Title *';
                                        break;
                                    default:
                                        echo 'Advertisement Title *';
                                        break;
                                }
                                ?>
                            </label>
                            <input type="text" class="form-control" id="title" name="title"
                                value="<?php echo $_POST['title'] ?? ''; ?>" required
                                placeholder="Enter a clear, descriptive title for your advertisement">
                        </div>

                        <!-- Description -->
                        <div class="form-group">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="6"
                                placeholder="Describe what you're offering in detail. Include prices, locations, contact methods, and any important details..."
                                required><?php echo $_POST['description'] ?? ''; ?></textarea>
                        </div>

                        <!-- Event-specific fields -->
                        <div id="eventFields"
                            style="display: <?php echo (($_POST['category'] ?? $advert_type) === 'event') ? 'block' : 'none'; ?>;">
                            <h4 class="mb-3">Event Details</h4>
                            <div class="row">
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="event_date" class="form-label">Event Date *</label>
                                        <input type="date" class="form-control" id="event_date" name="event_date"
                                            value="<?php echo $_POST['event_date'] ?? ''; ?>"
                                            min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="venue" class="form-label">Venue Type *</label>
                                        <select class="form-control" id="venue" name="venue">
                                            <option value="">Select Venue</option>
                                            <option value="on-campus" <?php echo ($_POST['venue'] ?? '') === 'on-campus' ? 'selected' : ''; ?>>On Campus</option>
                                            <option value="off-campus" <?php echo ($_POST['venue'] ?? '') === 'off-campus' ? 'selected' : ''; ?>>Off Campus</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="event_time_from" class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" id="event_time_from"
                                            name="event_time_from"
                                            value="<?php echo $_POST['event_time_from'] ?? ''; ?>">
                                    </div>
                                </div>
                                <div class="col col-md-6">
                                    <div class="form-group">
                                        <label for="event_time_to" class="form-label">End Time *</label>
                                        <input type="time" class="form-control" id="event_time_to" name="event_time_to"
                                            value="<?php echo $_POST['event_time_to'] ?? ''; ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-group">
                            <label for="contact_info" class="form-label">Contact Information</label>
                            <input type="text" class="form-control" id="contact_info" name="contact_info"
                                value="<?php echo $_POST['contact_info'] ?? ''; ?>"
                                placeholder="WhatsApp number, email, or other contact method">
                            <small class="text-muted">How should people contact you about this advertisement?</small>
                        </div>

                        <!-- Price/Compensation -->
                        <div class="form-group">
                            <label for="price" class="form-label">Price / Compensation</label>
                            <input type="text" class="form-control" id="price" name="price"
                                value="<?php echo $_POST['price'] ?? ''; ?>"
                                placeholder="e.g., Free, $10, Negotiable, etc.">
                        </div>

                        <!-- Image Upload -->
                        <div class="form-group">
                            <label for="images" class="form-label">Upload Images (Optional)</label>
                            <input type="file" class="form-control" id="images" name="images[]" multiple
                                accept="image/*">
                            <small class="text-muted">You can upload multiple images to showcase your offering</small>
                        </div>

                        <!-- Video URL -->
                        <div class="form-group">
                            <label for="video" class="form-label">Video URL (Optional)</label>
                            <input type="url" class="form-control" id="video" name="video"
                                value="<?php echo $_POST['video'] ?? ''; ?>" placeholder="https://youtube.com/...">
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1">
                                <i class="fas fa-paper-plane"></i>Submit for Review
                            </button>
                            <a href="index.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>Cancel
                            </a>
                        </div>

                        <div class="mt-3 text-center text-muted">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                Your advertisement will be reviewed by our team before publication
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleEventFields() {
        const category = document.getElementById('category').value;
        const eventFields = document.getElementById('eventFields');
        const titleLabel = document.querySelector('label[for="title"]');

        // Update title label based on category
        const titleLabels = {
            'food': 'Food Service Name *',
            'services': 'Service Name *',
            'products': 'Product Name *',
            'housing': 'Accommodation Title *',
            'tutoring': 'Tutoring Service Name *',
            'event': 'Event Title *',
            'other': 'Advertisement Title *'
        };

        titleLabel.textContent = titleLabels[category] || 'Advertisement Title *';

        // Show/hide event fields
        if (category === 'event') {
            eventFields.style.display = 'block';

            // Make event fields required
            document.getElementById('event_date').required = true;
            document.getElementById('venue').required = true;
            document.getElementById('event_time_from').required = true;
            document.getElementById('event_time_to').required = true;
        } else {
            eventFields.style.display = 'none';

            // Remove required from event fields
            document.getElementById('event_date').required = false;
            document.getElementById('venue').required = false;
            document.getElementById('event_time_from').required = false;
            document.getElementById('event_time_to').required = false;
        }
    }

    // Set minimum date to today for event date
    document.addEventListener('DOMContentLoaded', function () {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('event_date').min = today;

        // Initialize form based on current category
        toggleEventFields();
    });
</script>

<?php include 'includes/footer.php'; ?>