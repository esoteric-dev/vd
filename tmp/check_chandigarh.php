<?php
require __DIR__ . '/../config.php';
$db = getDB();
$q = 'chandigarh';
$stmt = $db->prepare("SELECT id,name FROM states WHERE LOWER(name) LIKE ? OR slug = ? LIMIT 1");
$stmt->execute(["%{$q}%", $q]);
$s = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$s) {
    echo "State 'Chandigarh' not found in states table.\n";
    exit(0);
}
$id = $s['id'];
echo "State: " . $s['name'] . " (id={$id})\n";
$d = $db->prepare("SELECT COUNT(*) FROM districts WHERE state_id=?");
$d->execute([$id]);
echo "Districts: " . $d->fetchColumn() . "\n";
$t = $db->prepare("SELECT COUNT(*) FROM tehsils t JOIN districts d ON t.district_id=d.id WHERE d.state_id=?");
$t->execute([$id]);
echo "Tehsils: " . $t->fetchColumn() . "\n";
 $b = $db->prepare("SELECT COUNT(*) FROM blocks b JOIN districts d ON b.district_id=d.id WHERE d.state_id=?");
 $b->execute([$id]);
 echo "Blocks: " . $b->fetchColumn() . "\n";
 $v = $db->prepare("SELECT COUNT(*) FROM villages v JOIN tehsils t2 ON v.tehsil_id=t2.id JOIN districts d ON t2.district_id=d.id WHERE d.state_id=?");
 $v->execute([$id]);
 echo "Villages: " . $v->fetchColumn() . "\n\n";
echo "Sample districts (up to 20):\n";
 $s2 = $db->prepare("SELECT id,name FROM districts WHERE state_id = ? ORDER BY name LIMIT 20");
 $s2->execute([$id]);
 $rows = $s2->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo " - {$r['name']} (id={$r['id']})\n";
}
