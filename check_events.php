<?php
require_once 'includes/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h2>Events Database Check</h2>";

// Check all events in database
$sql = "SELECT * FROM events";
$stmt = $db->prepare($sql);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($events) {
    echo "<h3>All Events in Database:</h3>";
    echo "<table border='1' style='width:100%; border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Title</th><th>Date</th><th>Approved</th><th>On Campus</th><th>Organizer</th></tr>";
    foreach ($events as $event) {
        $approved = $event['approved'] ? '✅ YES' : '❌ NO';
        $on_campus = $event['is_on_campus'] ? 'Yes' : 'No';
        echo "<tr>";
        echo "<td>{$event['id']}</td>";
        echo "<td>{$event['title']}</td>";
        echo "<td>{$event['date']}</td>";
        echo "<td>{$approved}</td>";
        echo "<td>{$on_campus}</td>";
        echo "<td>{$event['organizer']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ No events found in database at all!</p>";
}

// Check approved events only
echo "<h3>Approved Events (should show on events page):</h3>";
$sql_approved = "SELECT * FROM events WHERE approved = TRUE";
$stmt_approved = $db->prepare($sql_approved);
$stmt_approved->execute();
$approved_events = $stmt_approved->fetchAll(PDO::FETCH_ASSOC);

if ($approved_events) {
    echo "<p>✅ Found " . count($approved_events) . " approved events</p>";
    echo "<table border='1' style='width:100%; border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Title</th><th>Date</th><th>Organizer</th></tr>";
    foreach ($approved_events as $event) {
        echo "<tr>";
        echo "<td>{$event['id']}</td>";
        echo "<td>{$event['title']}</td>";
        echo "<td>{$event['date']}</td>";
        echo "<td>{$event['organizer']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ No approved events found!</p>";
    echo "<p>You need to approve events in the admin panel first.</p>";
}

// Quick fix: Approve all events (uncomment if needed)
/*
echo "<h3>Quick Fix: Approve All Events</h3>";
$update_sql = "UPDATE events SET approved = TRUE";
$update_stmt = $db->prepare($update_sql);
if ($update_stmt->execute()) {
    echo "<p>✅ All events have been approved!</p>";
} else {
    echo "<p>❌ Failed to approve events</p>";
}
*/
?>