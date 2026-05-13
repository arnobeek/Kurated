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
    $category = $_POST['category'] ?? '';
    $content = $_POST['content'] ?? '';
    $author_id = $_SESSION['user_id'];

    if (empty($title) || empty($category) || empty($content)) {
        $error = "Please fill in all required fields!";
    } else {
        // Handle image uploads
        $uploadedImages = [];
        $uploadErrors = [];

        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $uploadResult = $uploadHandler->handleMultipleUploads($_FILES['images'], 'blog');
            $uploadedImages = $uploadResult['files'];
            $uploadErrors = $uploadResult['errors'];
        }

        // Prepare images as JSON
        $imagesJson = !empty($uploadedImages) ? json_encode($uploadedImages) : null;

        $sql = "INSERT INTO blogs (title, category, content, images, author_id, approved, created_at) VALUES (?, ?, ?, ?, ?, FALSE, NOW())";
        $stmt = $db->prepare($sql);

        if ($stmt->execute([$title, $category, $content, $imagesJson, $author_id])) {
            $success = "Your blog post has been submitted for review and will be published when approved!";
            if (!empty($uploadErrors)) {
                $success .= " Note: Some images failed to upload: " . implode(', ', $uploadErrors);
            }
            // Clear form
            $_POST = [];
        } else {
            $error = "Failed to submit blog post. Please try again.";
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
                        <i class="fas fa-edit fa-2x text-primary mb-2"></i>
                        <h2>Write Blog Post</h2>
                        <p class="text-muted">Share your knowledge, experiences, and creativity with the community</p>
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
                        <div class="form-group">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="title" name="title"
                                value="<?php echo $_POST['title'] ?? ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-control" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Tech" <?php echo ($_POST['category'] ?? '') === 'Tech' ? 'selected' : ''; ?>>Science & Technology</option>
                                <option value="Lifestyle" <?php echo ($_POST['category'] ?? '') === 'Lifestyle' ? 'selected' : ''; ?>>Entertainment & Lifestyle</option>
                                <option value="Poems" <?php echo ($_POST['category'] ?? '') === 'Poems' ? 'selected' : ''; ?>>Poems</option>
                                <option value="Opinion" <?php echo ($_POST['category'] ?? '') === 'Opinion' ? 'selected' : ''; ?>>Opinion Pieces</option>
                                <option value="Essays" <?php echo ($_POST['category'] ?? '') === 'Essays' ? 'selected' : ''; ?>>Personal Essays</option>
                                <option value="Newsletters" <?php echo ($_POST['category'] ?? '') === 'Newsletters' ? 'selected' : ''; ?>>Newsletters</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="content" class="form-label">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="15"
                                placeholder="Write your blog post here..."
                                required><?php echo $_POST['content'] ?? ''; ?></textarea>
                        </div>

                        <!-- Image Upload -->
                        <div class="form-group">
                            <label for="images" class="form-label">Upload Images (Optional)</label>
                            <input type="file" class="form-control" id="images" name="images[]" multiple
                                accept="image/*">
                            <small class="text-muted">You can upload multiple images to enhance your blog post</small>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1">
                                <i class="fas fa-paper-plane"></i>Submit for Review
                            </button>
                            <a href="blogs.php" class="btn btn-outline">
                                <i class="fas fa-times"></i>Cancel
                            </a>
                        </div>

                        <div class="mt-3 text-center text-muted">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                Your post will be reviewed by our team before publication
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>