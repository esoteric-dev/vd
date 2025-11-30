<?php
// scripts/import_states.php
// Usage: php scripts/import_states.php --api-key=KEY [--batch-size=5000] [--limit=all]

require_once __DIR__ . "/../config.php";

$opts = getopt('', ['api-key:', 'batch-size::', 'limit::', 'offset::']);
$apiKey = isset($opts['api-key']) ? $opts['api-key'] : null;
$batchSize = isset($opts['batch-size']) ? (int)$opts['batch-size'] : 5000;
$offset = isset($opts['offset']) ? (int)$opts['offset'] : 0;

if (!$apiKey) {
    echo "Usage: php scripts/import_states.php --api-key=KEY [--batch-size=5000] [--offset=0]\n";
    exit(1);
}

$resource = 'c967fe8f-69c4-42df-8afc-8a2c98057437';
$baseUrl = "https://api.data.gov.in/resource/{$resource}?format=json";

try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// load existing states into map by code and by normalized name
$existingByCode = [];
$existingByName = [];
try {
    $stmt = $pdo->query("SELECT * FROM states");
    foreach ($stmt as $r) {
        if (isset($r['code'])) $existingByCode[(string)$r['code']] = $r;
        $existingByName[strtolower(trim($r['name']))] = $r;
    }
} catch (Exception $e) {
    // table may exist but have different columns; try by name only
    try {
        $stmt = $pdo->query("SELECT * FROM states");
        foreach ($stmt as $r) {
            $existingByName[strtolower(trim($r['name']))] = $r;
        }
    } catch (Exception $e2) {
        // ignore
    }
}

$found = [];
$log = '/tmp/import_states.log';
file_put_contents($log, date('c') . " - start states import\n", FILE_APPEND);

while (true) {
    $url = $baseUrl . '&limit=' . $batchSize . '&offset=' . $offset . '&api-key=' . urlencode($apiKey);
    echo "Fetching $url\n";
    $body = @file_get_contents($url);
    if ($body === false) { echo "Failed to fetch API\n"; break; }
    $json = json_decode($body, true);
    if (!$json) { echo "Invalid JSON response\n"; break; }
    $records = [];
    if (isset($json['records']) && is_array($json['records'])) $records = $json['records'];
    elseif (is_array($json) && array_values($json) === $json) $records = $json;
    if (empty($records)) { echo "No records at offset $offset\n"; break; }

    foreach ($records as $r) {
        $code = null;
        if (isset($r['stateCode'])) $code = trim((string)$r['stateCode']);
        $name = null;
        if (isset($r['stateNameEnglish'])) $name = trim($r['stateNameEnglish']);
        elseif (isset($r['stateNameLocal'])) $name = trim($r['stateNameLocal']);
        if ($name === null) continue;

        $key = $code ?: strtolower($name);
        if (isset($found[$key])) continue;
        // check existing
        if ($code && isset($existingByCode[$code])) { $found[$key] = $existingByCode[$code]; continue; }
        $lname = strtolower($name);
        if (isset($existingByName[$lname])) { $found[$key] = $existingByName[$lname]; continue; }

        // insert new state
        $insert = [];
        // detect table columns
        $colsAvail = [];
        try {
            $colsStmt = $pdo->query("DESCRIBE states");
            foreach ($colsStmt as $c) $colsAvail[] = $c['Field'];
        } catch (Exception $e) { }

        if (in_array('name', $colsAvail)) $insert['name'] = $name;
        if ($code) {
            if (in_array('code', $colsAvail)) $insert['code'] = $code;
            elseif (in_array('state_code', $colsAvail)) $insert['state_code'] = $code;
            elseif (in_array('external_id', $colsAvail)) $insert['external_id'] = $code;
        }
        if (in_array('slug', $colsAvail)) $insert['slug'] = preg_replace('/[^a-z0-9-]+/','-',strtolower(trim($name)));

        try {
            if ($insert) {
                $keys = array_keys($insert);
                $place = implode(',', array_fill(0, count($keys), '?'));
                $colsSql = implode(',', array_map(function($k){ return "`$k`"; }, $keys));
                $stmt = $pdo->prepare("INSERT INTO states ($colsSql) VALUES ($place)");
                $stmt->execute(array_values($insert));
                $id = $pdo->lastInsertId();
                $found[$key] = ['id'=>$id,'name'=>$name,'code'=>$code];
                file_put_contents($log, date('c') . " - inserted state: $name (id=$id)\n", FILE_APPEND);
                echo "Inserted state: $name\n";
            }
        } catch (Exception $e) {
            file_put_contents($log, date('c') . " - error inserting $name: " . $e->getMessage() . "\n", FILE_APPEND);
            echo "Error inserting state $name: " . $e->getMessage() . "\n";
        }
    }

    // stop when we've collected 40 unique states (safe upper bound)
    if (count($found) >= 40) { echo "Collected " . count($found) . " states — stopping.\n"; break; }

    $offset += $batchSize;
    // polite pause
    usleep(200000);
}

echo "Done. States inserted/seen: " . count($found) . "\n";
file_put_contents($log, date('c') . " - finished, total states=" . count($found) . "\n", FILE_APPEND);

// show current states table
try {
    $stmt = $pdo->query("SELECT id, name, code FROM states ORDER BY name");
    foreach ($stmt as $r) echo $r['id'] . ' - ' . $r['name'] . ' (' . ($r['code'] ?? '') . ')\n';
} catch (Exception $e) { }

exit(0);
