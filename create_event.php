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

$success = '';
$error = '';

if ($_POST) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $venue = $_POST['venue'] ?? '';
    $organizer = $_POST['organizer'] ?? '';
    $is_on_campus = isset($_POST['is_on_campus']) ? 1 : 0;
    $transport_info = $_POST['transport_info'] ?? '';
    $engagement = 0; // Default engagement
    
    if (empty($title) || empty($description) || empty($date) || empty($venue) || empty($organizer)) {
        $error = "Please fill in all required fields!";
    } else {
        // Handle file uploads
        $uploadedImages = [];
        $uploadErrors = [];
        
        if (isset($_FILES['flyer']) && !empty($_FILES['flyer']['name'])) {
            $uploadResult = $uploadHandler->handleMultipleUploads($_FILES['flyer'], 'event');
            $uploadedImages = $uploadResult['files'];
            $uploadErrors = $uploadResult['errors'];
        }
        
        // Handle video URL
        $videoUrl = $_POST['video_url'] ?? '';
        
        // Prepare flyer URL (use first uploaded image)
        $flyerUrl = !empty($uploadedImages) ? 'uploads/' . $uploadedImages[0] : null;
        
        // Combine date and time
        $fullDateTime = $date . ' ' . $time;
        
        // Insert into events table
        $sql = "INSERT INTO events (title, description, date, venue, organizer, flyer_url, video_url, transport_info, is_on_campus, engagement, approved) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, FALSE)";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$title, $description, $fullDateTime, $venue, $organizer, $flyerUrl, $videoUrl, $transport_info, $is_on_campus, $engagement])) {
            $success = "Your event has been submitted for review and will be published when approved!";
            if (!empty($uploadErrors)) {
                $success .= " Note: Some images failed to upload: " . implode(', ', $uploadErrors);
            }
            $_POST = []; // Clear form
        } else {
            $error = "Failed to submit event. Please try again.";
            error_log("Event insert error: " . print_r($stmt->errorInfo(), true));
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
                        <i class="fas fa-calendar-plus fa-2x text-primary mb-2"></i>
                        <h2>Create Event</h2>
                        <p class="text-muted">Organize and promote your campus event</p>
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
                        <!-- Event Title -->
                        <div class="form-group">
                            <label for="title" class="form-label">Event Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo $_POST['title'] ?? ''; ?>" required
                                   placeholder="Enter a clear, descriptive title for your event">
                        </div>
                        
                        <!-- Event Description -->
                        <div class="form-group">
                            <label for="description" class="form-label">Event Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" 
                                      placeholder="Describe your event in detail. Include what attendees can expect, special features, etc..." required><?php echo $_POST['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <!-- Date and Time -->
                        <div class="row">
                            <div class="col col-md-6">
                                <div class="form-group">
                                    <label for="date" class="form-label">Event Date *</label>
                                    <input type="date" class="form-control" id="date" name="date" 
                                           value="<?php echo $_POST['date'] ?? ''; ?>" 
                                           min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col col-md-6">
                                <div class="form-group">
                                    <label for="time" class="form-label">Event Time *</label>
                                    <input type="time" class="form-control" id="time" name="time" 
                                           value="<?php echo $_POST['time'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Venue and Organizer -->
                        <div class="row">
                            <div class="col col-md-6">
                                <div class="form-group">
                                    <label for="venue" class="form-label">Venue *</label>
                                    <input type="text" class="form-control" id="venue" name="venue" 
                                           value="<?php echo $_POST['venue'] ?? ''; ?>" required
                                           placeholder="e.g., Main Auditorium, Campus Center, etc.">
                                </div>
                            </div>
                            <div class="col col-md-6">
                                <div class="form-group">
                                    <label for="organizer" class="form-label">Organizer Name *</label>
                                    <input type="text" class="form-control" id="organizer" name="organizer" 
                                           value="<?php echo $_POST['organizer'] ?? ''; ?>" required
                                           placeholder="Your name or organization">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Location Type -->
                        <div class="form-group">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="is_on_campus" name="is_on_campus" 
                                       <?php echo isset($_POST['is_on_campus']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_on_campus">
                                    This is an on-campus event
                                </label>
                            </div>
                        </div>
                        
                        <!-- Transport Information (for off-campus events) -->
                        <div class="form-group">
                            <label for="transport_info" class="form-label">Transport Information</label>
                            <textarea class="form-control" id="transport_info" name="transport_info" rows="3" 
                                      placeholder="Provide transportation details for off-campus events (bus routes, parking, etc.)"><?php echo $_POST['transport_info'] ?? ''; ?></textarea>
                            <small class="text-muted">Only needed for off-campus events</small>
                        </div>
                        
                        <!-- Event Flyer Upload -->
                        <div class="form-group">
                            <label for="flyer" class="form-label">Event Flyer/Poster (Optional)</label>
                            <input type="file" class="form-control" id="flyer" name="flyer[]" multiple 
                                   accept="image/*">
                            <small class="text-muted">Upload event flyers or promotional images</small>
                        </div>
                        
                        <!-- Video URL -->
                        <div class="form-group">
                            <label for="video_url" class="form-label">Promotional Video URL (Optional)</label>
                            <input type="url" class="form-control" id="video_url" name="video_url" 
                                   value="<?php echo $_POST['video_url'] ?? ''; ?>" 
                                   placeholder="https://youtube.com/...">
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1">
                                <i class="fas fa-calendar-plus"></i>Submit Event for Review
                            </button>
                            <a href="events.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>Cancel
                            </a>
                        </div>
                        
                        <div class="mt-3 text-center text-muted">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                Your event will be reviewed by our team before publication
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

