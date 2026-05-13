<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

$blog_id = $_GET['id'] ?? 0;
$blog = null;

if ($blog_id) {
    $sql = "SELECT b.*, u.username, u.email 
            FROM blogs b 
            JOIN users u ON b.author_id = u.id 
            WHERE b.id = ? AND b.approved = TRUE";
    $stmt = $db->prepare($sql);
    $stmt->execute([$blog_id]);
    $blog = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$blog) {
    header("Location: blogs.php");
    exit;
}
?>

<div class="container main-container fade-in">
    <div class="row">
        <div class="col col-md-8">
            <article class="blog-post">
                <!-- Back Button -->
                <div class="mb-4">
                    <a href="blogs.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Blogs
                    </a>
                </div>

                <!-- Blog Header -->
                <header class="blog-header mb-4">
                    <span class="badge badge-info mb-2"><?php echo $blog['category']; ?></span>
                    <h1 class="blog-title"><?php echo htmlspecialchars($blog['title']); ?></h1>
                    <div class="blog-meta">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-user text-primary me-2"></i>
                            <span>By <?php echo htmlspecialchars($blog['username']); ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-calendar text-primary me-2"></i>
                            <span><?php echo isset($blog['created_at']) ? date('M j, Y', strtotime($blog['created_at'])) : 'Blog ID: ' . $blog['id']; ?></span>
                        </div>
                    </div>
                </header>

                <!-- Blog Images -->
                <?php
                $images = !empty($blog['images']) ? json_decode($blog['images'], true) : [];
                if (!empty($images) && is_array($images)):
                    ?>
                    <div class="blog-images mb-4">
                        <div class="row">
                            <?php foreach ($images as $index => $image): ?>
                                <div class="col col-md-6 mb-3">
                                    <img src="uploads/<?php echo htmlspecialchars($image); ?>" class="img-fluid rounded"
                                        alt="Blog image <?php echo $index + 1; ?>" style="cursor: pointer;"
                                        onclick="openImageModal('uploads/<?php echo htmlspecialchars($image); ?>')">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Blog Content -->
                <div class="blog-content">
                    <?php echo nl2br(htmlspecialchars($blog['content'])); ?>
                </div>

                <!-- Blog Actions -->
                <div class="blog-actions mt-4 pt-4 border-top">
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline" onclick="likeBlog(<?php echo $blog['id']; ?>)">
                            <i class="fas fa-heart"></i> Like
                        </button>
                        <button class="btn btn-outline"
                            onclick="shareBlog('<?php echo htmlspecialchars($blog['title']); ?>')">
                            <i class="fas fa-share"></i> Share
                        </button>
                        <button class="btn btn-outline" onclick="printBlog()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <!-- Sidebar -->
        <div class="col col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4>About the Author</h4>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="author-avatar me-3">
                            <i class="fas fa-user-circle fa-3x text-primary"></i>
                        </div>
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($blog['username']); ?></h5>
                            <small class="text-muted">Blog Author</small>
                        </div>
                    </div>
                    <p class="text-muted">This author has contributed to our campus community through their blog posts.
                    </p>
                </div>
            </div>

            <!-- Related Blogs -->
            <div class="card mt-4">
                <div class="card-header">
                    <h4>More from <?php echo $blog['category']; ?></h4>
                </div>
                <div class="card-body">
                    <?php
                    // Get related blogs from same category
                    $related_sql = "SELECT b.*, u.username 
                                   FROM blogs b 
                                   JOIN users u ON b.author_id = u.id 
                                   WHERE b.category = ? AND b.approved = TRUE AND b.id != ?
                                   ORDER BY b.id DESC LIMIT 3";
                    $related_stmt = $db->prepare($related_sql);
                    $related_stmt->execute([$blog['category'], $blog_id]);
                    $related_blogs = $related_stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($related_blogs):
                        ?>
                        <?php foreach ($related_blogs as $related_blog): ?>
                            <div class="related-blog mb-3">
                                <h6><a href="blog_detail.php?id=<?php echo $related_blog['id']; ?>"
                                        class="text-decoration-none">
                                        <?php echo htmlspecialchars($related_blog['title']); ?>
                                    </a></h6>
                                <small class="text-muted">By <?php echo htmlspecialchars($related_blog['username']); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No other posts in this category yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close" onclick="closeImageModal()">&times;</span>
        <img id="modalImage" src="" alt="Blog image" class="img-fluid">
    </div>
</div>

<style>
    .blog-post {
        background: white;
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
    }

    .blog-title {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 1rem;
    }

    .blog-content {
        font-size: 1.1rem;
        line-height: 1.8;
        color: var(--dark-light);
    }

    .blog-images img {
        transition: transform 0.3s ease;
    }

    .blog-images img:hover {
        transform: scale(1.02);
    }

    .modal {
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.9);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        position: relative;
        max-width: 90%;
        max-height: 90%;
    }

    .close {
        position: absolute;
        top: -40px;
        right: 0;
        color: white;
        font-size: 2rem;
        cursor: pointer;
    }

    .related-blog {
        border-bottom: 1px solid var(--gray-light);
        padding-bottom: 0.5rem;
    }

    .related-blog:last-child {
        border-bottom: none;
    }
</style>

<script>
    function openImageModal(imageSrc) {
        document.getElementById('modalImage').src = imageSrc;
        document.getElementById('imageModal').style.display = 'flex';
    }

    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
    }

    function likeBlog(blogId) {
        alert('Liked blog ' + blogId + '! (In a real app, this would update the database)');
    }

    function shareBlog(blogTitle) {
        if (navigator.share) {
            navigator.share({
                title: blogTitle,
                text: 'Check out this blog post on Kurated!',
                url: window.location.href,
            });
        } else {
            alert('Share this blog: ' + blogTitle);
        }
    }

    function printBlog() {
        window.print();
    }

    // Close modal when clicking outside
    document.getElementById('imageModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeImageModal();
        }
    });
</script>

<?php include 'includes/footer.php'; ?>