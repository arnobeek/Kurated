<?php
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Database Migration: Adding created_at to blogs table</h2>";

try {
    // Check if created_at column exists
    $sql = "SHOW COLUMNS FROM blogs LIKE 'created_at'";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $column_exists = $stmt->fetch();

    if (!$column_exists) {
        echo "<p>Adding created_at column to blogs table...</p>";

        // Add created_at column
        $sql = "ALTER TABLE blogs ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
        $db->exec($sql);

        echo "<p style='color: green;'>✅ created_at column added successfully!</p>";

        // Update existing records with a default timestamp
        $sql = "UPDATE blogs SET created_at = NOW() WHERE created_at IS NULL";
        $db->exec($sql);

        echo "<p style='color: green;'>✅ Existing records updated with current timestamp!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ created_at column already exists.</p>";
    }

    // Verify the column was added
    $sql = "DESCRIBE blogs";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Updated blogs table structure:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li>" . $column['Field'] . " (" . $column['Type'] . ")</li>";
    }
    echo "</ul>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
