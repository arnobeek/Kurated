<?php
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/upload_handler.php';

$database = new Database();
$db = $database->getConnection();
$uploadHandler = new UploadHandler();

echo "<h2>Upload System Test</h2>";

// Test 1: Check upload directory
echo "<h3>1. Upload Directory Check</h3>";
$uploadPath = UPLOAD_PATH;
if (is_dir($uploadPath)) {
    echo "<p style='color: green;'>✅ Upload directory exists: " . $uploadPath . "</p>";

    if (is_writable($uploadPath)) {
        echo "<p style='color: green;'>✅ Upload directory is writable</p>";
    } else {
        echo "<p style='color: red;'>❌ Upload directory is not writable</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Upload directory does not exist</p>";
}

// Test 2: Check .htaccess file
echo "<h3>2. Security Check</h3>";
$htaccessPath = $uploadPath . '.htaccess';
if (file_exists($htaccessPath)) {
    echo "<p style='color: green;'>✅ .htaccess security file exists</p>";
} else {
    echo "<p style='color: red;'>❌ .htaccess security file missing</p>";
}

// Test 3: Check database tables for upload fields
echo "<h3>3. Database Schema Check</h3>";

// Check blogs table
try {
    $sql = "DESCRIBE blogs";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hasImages = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'images') {
            $hasImages = true;
            break;
        }
    }

    if ($hasImages) {
        echo "<p style='color: green;'>✅ Blogs table has 'images' column</p>";
    } else {
        echo "<p style='color: red;'>❌ Blogs table missing 'images' column</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking blogs table: " . $e->getMessage() . "</p>";
}

// Check adverts table
try {
    $sql = "DESCRIBE adverts";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hasImages = false;
    $hasVideo = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'images')
            $hasImages = true;
        if ($column['Field'] === 'video')
            $hasVideo = true;
    }

    if ($hasImages) {
        echo "<p style='color: green;'>✅ Adverts table has 'images' column</p>";
    } else {
        echo "<p style='color: red;'>❌ Adverts table missing 'images' column</p>";
    }

    if ($hasVideo) {
        echo "<p style='color: green;'>✅ Adverts table has 'video' column</p>";
    } else {
        echo "<p style='color: red;'>❌ Adverts table missing 'video' column</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking adverts table: " . $e->getMessage() . "</p>";
}

// Test 4: Check existing content with images
echo "<h3>4. Content with Images Check</h3>";

// Check blogs with images
try {
    $sql = "SELECT COUNT(*) as count FROM blogs WHERE images IS NOT NULL AND images != ''";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Blogs with images: " . $result['count'] . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking blogs with images: " . $e->getMessage() . "</p>";
}

// Check adverts with images
try {
    $sql = "SELECT COUNT(*) as count FROM adverts WHERE images IS NOT NULL AND images != ''";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Advertisements with images: " . $result['count'] . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking adverts with images: " . $e->getMessage() . "</p>";
}

// Test 5: Check file permissions
echo "<h3>5. File System Check</h3>";
$testFile = $uploadPath . 'test_' . time() . '.txt';
if (file_put_contents($testFile, 'test')) {
    echo "<p style='color: green;'>✅ Can write files to upload directory</p>";
    unlink($testFile); // Clean up
} else {
    echo "<p style='color: red;'>❌ Cannot write files to upload directory</p>";
}

// Test 6: Check upload handler class
echo "<h3>6. Upload Handler Test</h3>";
if (class_exists('UploadHandler')) {
    echo "<p style='color: green;'>✅ UploadHandler class exists</p>";

    $handler = new UploadHandler();
    echo "<p>Max file size: " . (5 * 1024 * 1024) . " bytes (5MB)</p>";
    echo "<p>Allowed types: jpg, jpeg, png, gif, webp</p>";
} else {
    echo "<p style='color: red;'>❌ UploadHandler class not found</p>";
}

// Test 7: Check form enctype
echo "<h3>7. Form Configuration Check</h3>";
$files_to_check = ['advertise.php', 'write_blog.php', 'create_event.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if (strpos($content, 'enctype="multipart/form-data"') !== false) {
            echo "<p style='color: green;'>✅ $file has correct enctype</p>";
        } else {
            echo "<p style='color: red;'>❌ $file missing enctype</p>";
        }
    }
}

echo "<h3>8. Quick Actions</h3>";
echo "<p><a href='advertise.php' class='btn btn-primary'>Test Advertisement Upload</a></p>";
echo "<p><a href='write_blog.php' class='btn btn-primary'>Test Blog Upload</a></p>";
echo "<p><a href='create_event.php' class='btn btn-primary'>Test Event Upload</a></p>";
echo "<p><a href='admin.php' class='btn btn-warning'>Check Admin Dashboard</a></p>";
?>

<?php include 'includes/footer.php'; ?>
