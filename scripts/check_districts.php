<?php
require_once __DIR__ . '/../config.php';
try {
    $c = getDB();
    $rows = $c->query("SELECT id, name FROM districts ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    echo "districts=" . count($rows) . "\n";
    foreach ($rows as $r) echo json_encode($r) . "\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
