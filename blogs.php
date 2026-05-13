<?php
require_once 'includes/header.php';
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

// Fetch approved blogs by category
$categories = ['Tech', 'Lifestyle', 'Poems', 'Opinion', 'Essays', 'Newsletters'];
$blogs_by_category = [];

foreach ($categories as $category) {
    $sql = "SELECT b.*, u.username 
            FROM blogs b 
            JOIN users u ON b.author_id = u.id 
            WHERE b.approved = TRUE AND b.category = ?
            ORDER BY b.id DESC LIMIT 6";
    $blogs_by_category[$category] = $database->fetchAll($sql, [$category]);
}
?>

<div class="container main-container fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Blogs</h1>
        <?php if ($auth->isLoggedIn()): ?>
            <a href="write_blog.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>Write Blog
            </a>
        <?php endif; ?>
    </div>

    <?php foreach ($categories as $category): ?>
        <?php if (!empty($blogs_by_category[$category])): ?>
            <section class="mb-5">
                <h2 class="mb-3"><?php echo $category; ?></h2>
                <div class="row">
                    <?php foreach ($blogs_by_category[$category] as $blog): ?>
                        <div class="col col-md-4">
                            <div class="card h-100">
                                <?php
                                // Display blog images if available
                                $images = !empty($blog['images']) ? json_decode($blog['images'], true) : [];
                                if (!empty($images) && is_array($images)):
                                    ?>
                                    <img src="uploads/<?php echo htmlspecialchars($images[0]); ?>" class="card-img"
                                        alt="<?php echo htmlspecialchars($blog['title']); ?>" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>

                                <div class="card-body d-flex flex-column">
                                    <span class="badge badge-info mb-2"><?php echo $blog['category']; ?></span>
                                    <h3 class="card-title"><?php echo htmlspecialchars($blog['title']); ?></h3>
                                    <p class="card-text flex-grow-1">
                                        <?php echo substr(strip_tags($blog['content']), 0, 150) . '...'; ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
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
            </section>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php
    $all_empty = true;
    foreach ($blogs_by_category as $blogs) {
        if (!empty($blogs)) {
            $all_empty = false;
            break;
        }
    }

    if ($all_empty): ?>
        <div class="text-center" style="padding: 3rem 0;">
            <i class="fas fa-file-alt fa-3x text-muted mb-2"></i>
            <h3>No blog posts available</h3>
            <p class="text-muted">Be the first to write a blog post!</p>
            <?php if ($auth->isLoggedIn()): ?>
                <a href="write_blog.php" class="btn btn-primary mt-2">
                    <i class="fas fa-plus"></i>Write First Blog
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary mt-2">
                    <i class="fas fa-sign-in-alt"></i>Login to Write
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>