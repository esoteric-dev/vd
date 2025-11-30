<?php
require_once __DIR__ . '/../config.php';
try {
    $c = getDB();
    $has = (int)$c->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tehsils'")->fetchColumn();
    echo "has_tehsils={$has}\n";
    if ($has) {
        $count = (int) $c->query("SELECT COUNT(*) FROM tehsils")->fetchColumn();
        echo "count={$count}\n";
        $rows = $c->query("SELECT id, name, district_id FROM tehsils LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) echo json_encode($r) . "\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
