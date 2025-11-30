<?php
require 'config.php';
$db = getDB();
$tehsilId = $db->query("SELECT id FROM tehsils LIMIT 1")->fetchColumn();
if (!$tehsilId) { echo "No tehsils found\n"; exit(0); }
$stmt = $db->prepare("SELECT id,name,population FROM villages WHERE tehsil_id = ? ORDER BY name LIMIT 5");
$stmt->execute([$tehsilId]);
while ($v = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $name = htmlspecialchars($v['name']);
    $pop = (isset($v['population']) && (int)$v['population'] > 0) ? (' (' . (int)$v['population'] . ')') : '';
    echo $name . $pop . "\n";
}
