<?php
// scripts/validate_import.php
// Run: php scripts/validate_import.php
require_once __DIR__ . '/../config.php';

function h($s){ echo $s . PHP_EOL; }

try {
    $db = getDB();
} catch (Exception $e) {
    echo "DB connect error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

h("VALIDATION REPORT - " . date('c'));
h(str_repeat('=',60));

$dbName = $db->query("SELECT DATABASE() AS db")->fetchColumn();
h("Database: " . $dbName);

$tables = ['states','districts','tehsils','blocks','villages'];
foreach ($tables as $t) {
    try { $c = $db->query("SELECT COUNT(*) AS c FROM `{$t}`")->fetchColumn(); } catch (Exception $e) { $c = 'ERR: '.$e->getMessage(); }
    h(str_pad($t,12) . ": " . $c);
}

h('');
h('ORPHAN / INTEGRITY CHECKS');
h(str_repeat('-',40));
$checks = [
    "districts_without_state" => "SELECT COUNT(*) FROM districts WHERE state_id IS NULL",
    "tehsils_without_district" => "SELECT COUNT(*) FROM tehsils WHERE district_id IS NULL",
    "blocks_without_tehsil" => "SELECT COUNT(*) FROM blocks WHERE tehsil_id IS NULL",
    "villages_missing_parents" => "SELECT COUNT(*) FROM villages WHERE state_id IS NULL OR district_id IS NULL OR tehsil_id IS NULL",
];
foreach ($checks as $k=>$sql) {
    try { $v = (int) $db->query($sql)->fetchColumn(); } catch (Exception $e) { $v = 'ERR: '.$e->getMessage(); }
    h(str_pad($k,25) . ": " . $v);
}

h('');
h('SAMPLE ORPHANS (up to 20)');
h(str_repeat('-',40));
$sample = $db->query("SELECT id,name,slug,state_id,district_id,tehsil_id FROM villages WHERE state_id IS NULL OR district_id IS NULL OR tehsil_id IS NULL LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
if (!$sample) {
    h("No orphan villages found.");
} else {
    foreach ($sample as $r) h(implode(' | ', [$r['id'],$r['name'],$r['slug'],$r['state_id'],$r['district_id'],$r['tehsil_id']]));
}

h('');
h('DUPLICATES / SLUG CHECKS');
h(str_repeat('-',40));
try {
    $dup = $db->query("SELECT slug, COUNT(*) AS c FROM villages WHERE slug IS NOT NULL AND slug<>'' GROUP BY slug HAVING c>1 ORDER BY c DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    $missingSlug = $db->query("SELECT COUNT(*) FROM villages WHERE slug IS NULL OR slug='' ")->fetchColumn();
    h("villages_missing_slug: " . $missingSlug);
    if ($dup) {
        h("Top duplicate slugs (slug | count):");
        foreach ($dup as $d) h(" - {$d['slug']} | {$d['c']}");
    } else {
        h("No duplicated village slugs found (top 20).\n");
    }
} catch (Exception $e) { h('Slug check error: ' . $e->getMessage()); }

h('');
h('TOP STATES BY VILLAGE COUNT (top 20)');
h(str_repeat('-',40));
try {
    $rows = $db->query("SELECT s.id,s.name,COUNT(v.id) AS villages FROM states s LEFT JOIN villages v ON v.state_id=s.id GROUP BY s.id ORDER BY villages DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) h(str_pad($r['id'],3) . ' | ' . str_pad($r['name'],30) . ' | villages=' . $r['villages']);
} catch (Exception $e) { h('Top states error: '.$e->getMessage()); }

h('');
h('DATE RANGE (created_at)');
h(str_repeat('-',40));
foreach ($tables as $t) {
    try {
        $min = $db->query("SELECT MIN(created_at) FROM `{$t}`")->fetchColumn();
        $max = $db->query("SELECT MAX(created_at) FROM `{$t}`")->fetchColumn();
        h(str_pad($t,12) . ": min=" . ($min?:'N/A') . ' max=' . ($max?:'N/A'));
    } catch (Exception $e) { h(str_pad($t,12) . ": ERR " . $e->getMessage()); }
}

h('');
h('SAMPLE VILLAGES (latest 20)');
h(str_repeat('-',40));
$v = $db->query("SELECT id,name,slug,state_id,district_id,tehsil_id,created_at FROM villages ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
foreach ($v as $r) h(implode(' | ', [$r['id'],$r['name'],$r['slug'],$r['state_id'],$r['district_id'],$r['tehsil_id'],$r['created_at']]));

h('');
h('VALIDATION COMPLETE.');
h(str_repeat('=',60));

exit(0);
