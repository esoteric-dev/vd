<?php
require_once __DIR__ . '/../config.php';
try {
    $c = getDB();
    $perPage = 100;
    $offset = 0;
    $stmt = $c->prepare("SELECT t.id, t.name as tehsil_name, d.name as district_name, s.name as state_name FROM tehsils t JOIN districts d ON t.district_id = d.id JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name, t.name LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "rows=".count($rows)."\n";
    foreach ($rows as $r) echo json_encode($r)."\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
