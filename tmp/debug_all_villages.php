<?php
require __DIR__ . '/../config.php';
try {
    $conn = getDB();
    $perPage = 100;
    $page = 1;
    $offset = 0;
    $colStmt = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'villages'");
    $colStmt->execute();
    $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
    var_export($cols);
    $has_tehsil_col = in_array('tehsil_id', $cols);
    $has_district_col = in_array('district_id', $cols);
    $has_block_col = in_array('block_id', $cols);
    echo "\nhas_district={$has_district_col} has_tehsil={$has_tehsil_col} has_block={$has_block_col}\n";
    if ($has_district_col) {
        $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN districts d ON v.district_id = d.id LEFT JOIN states s ON d.state_id = s.id LEFT JOIN tehsils t ON v.tehsil_id = t.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    } elseif ($has_tehsil_col) {
        $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN tehsils t ON v.tehsil_id = t.id LEFT JOIN districts d ON t.district_id = d.id LEFT JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    } elseif ($has_block_col) {
        $blocksTehsil = (bool) $conn->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'tehsil_id'")->fetchColumn();
        if ($blocksTehsil) {
            $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN blocks b ON v.block_id = b.id LEFT JOIN tehsils t ON b.tehsil_id = t.id LEFT JOIN districts d ON t.district_id = d.id LEFT JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        } else {
            $sql = "SELECT v.id, v.name as village_name, NULL as state_name, NULL as district_name, NULL as tehsil_name FROM villages v ORDER BY v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        }
    } else {
        $sql = "SELECT v.id, v.name as village_name, NULL as state_name, NULL as district_name, NULL as tehsil_name FROM villages v ORDER BY v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    }
    echo "SQL: " . $sql . "\n";
    $stmt = $conn->query($sql);
    if ($stmt === false) {
        $err = $conn->errorInfo();
        echo "Query failed: " . json_encode($err) . "\n";
    } else {
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Rows returned: " . count($rows) . "\n";
        if (count($rows) > 0) {
            print_r(array_slice($rows,0,3));
        }
    }
} catch (Exception $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
}
