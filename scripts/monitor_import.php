<?php
// monitor_import.php
// Run as: php scripts/monitor_import.php --interval=300
// Appends periodic summaries to /tmp/import_monitor.log

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--interval=') === 0) $opts['interval'] = (int) substr($a, 11);
}

$interval = isset($opts['interval']) && $opts['interval'] > 0 ? $opts['interval'] : 300;

chdir(__DIR__ . '/..');

require_once __DIR__ . '/../config.php';

function dbCounts($db)
{
    $tables = ['states','districts','tehsils','blocks','villages'];
    $out = [];
    foreach ($tables as $t) {
        try {
            $stmt = $db->query("SELECT COUNT(*) AS c FROM `{$t}`");
            $out[$t] = (int) $stmt->fetch(PDO::FETCH_ASSOC)['c'];
        } catch (Exception $e) {
            $out[$t] = null;
        }
    }
    return $out;
}

function orphanCounts($db)
{
    $out = [];
    try {
        $out['districts_without_state'] = (int) $db->query('SELECT COUNT(*) AS c FROM districts WHERE state_id IS NULL')->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) { $out['districts_without_state'] = null; }
    try {
        $out['tehsils_without_district'] = (int) $db->query('SELECT COUNT(*) AS c FROM tehsils WHERE district_id IS NULL')->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) { $out['tehsils_without_district'] = null; }
    try {
        $out['blocks_without_tehsil'] = (int) $db->query('SELECT COUNT(*) AS c FROM blocks WHERE tehsil_id IS NULL')->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) { $out['blocks_without_tehsil'] = null; }
    try {
        $out['villages_without_tehsil'] = (int) $db->query('SELECT COUNT(*) AS c FROM villages WHERE tehsil_id IS NULL OR district_id IS NULL OR state_id IS NULL')->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) { $out['villages_without_tehsil'] = null; }
    return $out;
}

$logFile = '/tmp/import_monitor.log';

echo "Starting import monitor (interval={$interval}s). Writing to {$logFile}\n";

while (true) {
    $now = date('c');
    $offsetFile = __DIR__ . '/../tmp/import_offset.txt';
    $offset = file_exists($offsetFile) ? trim(@file_get_contents($offsetFile)) : 'N/A';

    try {
        $db = getDB();
        $counts = dbCounts($db);
        $orphans = orphanCounts($db);
    } catch (Exception $e) {
        $counts = ['states'=>null,'districts'=>null,'tehsils'=>null,'blocks'=>null,'villages'=>null];
        $orphans = ['error' => $e->getMessage()];
    }

    $tail = '';
    if (file_exists('/tmp/import_api.log')) {
        $tail = trim(shell_exec('tail -n 6 /tmp/import_api.log 2>/dev/null'));
    }

    $lines = [];
    $lines[] = "--- IMPORT MONITOR SNAPSHOT - {$now} ---";
    $lines[] = "offset: {$offset}";
    $lines[] = "counts: states={$counts['states']}, districts={$counts['districts']}, tehsils={$counts['tehsils']}, blocks={$counts['blocks']}, villages={$counts['villages']}";
    if (isset($orphans['districts_without_state'])) {
        $lines[] = "orphans: districts_without_state={$orphans['districts_without_state']}, tehsils_without_district={$orphans['tehsils_without_district']}, blocks_without_tehsil={$orphans['blocks_without_tehsil']}, villages_without_parents={$orphans['villages_without_tehsil']}";
    } else {
        $lines[] = "orphans: " . (isset($orphans['error']) ? $orphans['error'] : json_encode($orphans));
    }
    if ($tail !== '') {
        $lines[] = "recent log:\n" . $tail;
    }
    $lines[] = "";

    $out = implode("\n", $lines) . "\n";
    file_put_contents($logFile, $out, FILE_APPEND | LOCK_EX);
    echo $out;
    flush();

    sleep($interval);
}
