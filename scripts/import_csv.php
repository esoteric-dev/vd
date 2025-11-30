<?php
// scripts/import_csv.php
// Usage:
// php scripts/import_csv.php --file=path/to/file.csv --table=villages --key=name --dry-run

require_once __DIR__ . "/../config.php";

$opts = getopt('', ['file:', 'table:', 'key::', 'delimiter::', 'enclosure::', 'escape::', 'dry-run::', 'batch-size::']);
$file = isset($opts['file']) ? $opts['file'] : null;
$table = isset($opts['table']) ? $opts['table'] : null;
$keyCols = isset($opts['key']) ? array_map('trim', explode(',', $opts['key'])) : [];
$delimiter = isset($opts['delimiter']) ? $opts['delimiter'] : ',';
$enclosure = isset($opts['enclosure']) ? $opts['enclosure'] : '"';
$escape = isset($opts['escape']) ? $opts['escape'] : '\\';
$dryRun = isset($opts['dry-run']);
$batchSize = isset($opts['batch-size']) ? (int)$opts['batch-size'] : 500;

if (!$file || !$table) {
    echo "Usage: php scripts/import_csv.php --file=CSV --table=TABLE [--key=col1,col2] [--dry-run]\n";
    exit(1);
}

if (!file_exists($file)) {
    echo "CSV file not found: $file\n";
    exit(1);
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// helpers
function listColumns(PDO $pdo, $table) {
    try {
        $stmt = $pdo->query("DESCRIBE `" . $table . "`");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(function($c){ return $c['Field']; }, $cols);
    } catch (Exception $e) { return []; }
}

function insertRow(PDO $pdo, $table, $data) {
    if (empty($data)) return null;
    $keys = array_keys($data);
    $cols = array_map(function($k){ return "`$k`"; }, $keys);
    $placeholders = array_fill(0, count($keys), '?');
    $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($data));
    return $pdo->lastInsertId();
}

function updateRow(PDO $pdo, $table, $id, $data) {
    if (empty($data)) return null;
    $parts = [];
    $vals = [];
    foreach ($data as $k => $v) { $parts[] = "`$k` = ?"; $vals[] = $v; }
    $vals[] = $id;
    $sql = "UPDATE `$table` SET " . implode(', ', $parts) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($vals);
}

function findRowByKeys(PDO $pdo, $table, $keys) {
    if (empty($keys)) return null;
    $parts = [];
    $vals = [];
    foreach ($keys as $k => $v) { $parts[] = "`$k` = ?"; $vals[] = $v; }
    $sql = "SELECT * FROM `$table` WHERE " . implode(' AND ', $parts) . " LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($vals);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$tableCols = listColumns($pdo, $table);
if (empty($tableCols)) {
    echo "Table `$table` not found or has no columns.\n";
    exit(1);
}

$handle = fopen($file, 'r');
if (!$handle) { echo "Failed to open CSV file.\n"; exit(1); }

$header = fgetcsv($handle, 0, $delimiter, $enclosure, $escape);
if ($header === false) { echo "CSV appears empty.\n"; exit(1); }

// normalize header names to column-like keys
$headerMap = [];
foreach ($header as $i => $h) {
    $k = trim($h);
    $k = preg_replace('/[^a-z0-9_]/i', '_', $k);
    $headerMap[$i] = $k;
}

// Map CSV columns to DB columns where possible
$csvToDb = [];
foreach ($headerMap as $i => $colName) {
    // prefer exact match, then lowercase match
    if (in_array($colName, $tableCols)) $csvToDb[$i] = $colName;
    else {
        $lc = strtolower($colName);
        foreach ($tableCols as $tc) if (strtolower($tc) === $lc) { $csvToDb[$i] = $tc; break; }
    }
}

// If keyCols provided, ensure they exist in the table or mapped
$keyColsResolved = [];
foreach ($keyCols as $k) {
    $found = false;
    foreach ($tableCols as $tc) if (strtolower($tc) === strtolower($k)) { $keyColsResolved[] = $tc; $found = true; break; }
    if (!$found) {
        // try mapping from header
        foreach ($headerMap as $i => $h) if (strtolower($h) === strtolower($k)) { if (isset($csvToDb[$i])) $keyColsResolved[] = $csvToDb[$i]; $found = true; break; }
    }
}

// Logging
$log = '/tmp/import_csv.log';
file_put_contents($log, date('c') . " - import_csv started file=$file table=$table dry_run=" . ($dryRun?1:0) . "\n", FILE_APPEND);

$rowNum = 1;
$inserted = 0; $updated = 0; $skipped = 0;

while (($row = fgetcsv($handle, 0, $delimiter, $enclosure, $escape)) !== false) {
    $rowNum++;
    $data = [];
    foreach ($row as $i => $val) {
        if (!isset($csvToDb[$i])) continue; // unmapped column
        $col = $csvToDb[$i];
        $data[$col] = trim($val);
    }
    if (empty($data)) { $skipped++; continue; }

    // Build key values
    $keyVals = [];
    foreach ($keyColsResolved as $kc) {
        if (isset($data[$kc])) $keyVals[$kc] = $data[$kc];
    }

    try {
        $pdo->beginTransaction();
        $existing = null;
        if (!empty($keyVals)) $existing = findRowByKeys($pdo, $table, $keyVals);

        if ($existing) {
            if (!$dryRun) {
                updateRow($pdo, $table, $existing['id'], $data);
            }
            $updated++;
            file_put_contents($log, date('c') . " - updated row id={$existing['id']} (file_row=$rowNum)\n", FILE_APPEND);
        } else {
            if (!$dryRun) {
                $id = insertRow($pdo, $table, $data);
            } else {
                $id = null;
            }
            $inserted++;
            file_put_contents($log, date('c') . " - inserted id={$id} (file_row=$rowNum)\n", FILE_APPEND);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        file_put_contents($log, date('c') . " - error row $rowNum: " . $e->getMessage() . "\n", FILE_APPEND);
        echo "Error on row $rowNum: " . $e->getMessage() . "\n";
    }

    // basic batching pause
    if (($rowNum % $batchSize) === 0) usleep(200000);
}

fclose($handle);
file_put_contents($log, date('c') . " - finished inserted=$inserted updated=$updated skipped=$skipped\n", FILE_APPEND);

echo "Done. inserted=$inserted updated=$updated skipped=$skipped. Logs: $log\n";

exit(0);
