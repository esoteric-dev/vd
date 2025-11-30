<?php
require __DIR__ . '/../config.php';
$conn = getDB();
$sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN districts d ON v.district_id = d.id LEFT JOIN states s ON d.state_id = s.id LEFT JOIN tehsils t ON v.tehsil_id = t.id ORDER BY s.name, d.name, t.name, v.name LIMIT 100 OFFSET 0";
$stmt = $conn->query($sql);
// include sidebar which previously overwrote $stmt
include __DIR__ . '/../left-sidebar.php';
if (!isset($stmt)) {
    echo "stmt not set\n";
    exit(1);
}
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "After include, rows: " . count($rows) . "\n";
if (count($rows) > 0) {
    echo "First: " . $rows[0]['village_name'] . " - " . $rows[0]['state_name'] . "\n";
}
?>