<?php
// CLI import scaffold: scripts/import_api.php
// Usage:
// php scripts/import_api.php --url="https://example.com/data.json" [--token="APIKEY"] [--dry-run]

require_once __DIR__ . "/../config.php";

$options = getopt('', ['url:', 'token::', 'dry-run::', 'limit::', 'offset::', 'batch-size::', 'resume::']);

if (empty($options['url'])) {
    echo "Usage: php scripts/import_api.php --url=API_URL [--token=API_TOKEN] [--dry-run]\n";
    exit(1);
}

$apiUrl = $options['url'];
$apiToken = isset($options['token']) ? $options['token'] : null;
$dryRun = isset($options['dry-run']);
$cliLimit = isset($options['limit']) ? (int)$options['limit'] : null; // total limit across all batches
$cliOffset = isset($options['offset']) ? (int)$options['offset'] : 0;
$batchSize = isset($options['batch-size']) ? max(1,(int)$options['batch-size']) : 1000;
$resumeFlag = isset($options['resume']);

echo "Fetching: $apiUrl\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
$headers = [
    'Accept: application/json',
];
if ($apiToken) {
    // support common auth styles; user can change if needed
    $headers[] = 'Authorization: Bearer ' . $apiToken;
}
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

$body = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
    echo "cURL error: $err\n";
    exit(1);
}
if ($code < 200 || $code >= 300) {
    echo "HTTP error: $code\n";
    echo "Response:\n" . substr($body, 0, 1000) . "\n";
    exit(1);
}

$data = json_decode($body, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "Invalid JSON response: " . json_last_error_msg() . "\n";
    exit(1);
}

// Print summary
if (is_array($data)) {
    echo "Top-level JSON is an array with " . count($data) . " items\n";
    $sample = array_slice($data, 0, 3);
} else {
    echo "Top-level JSON is an object\n";
    $sample = $data;
}

echo "Sample:\n";
echo json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

// Save raw sample for inspection
@mkdir(__DIR__ . '/../tmp', 0777, true);
file_put_contents(__DIR__ . '/../tmp/import_api_sample.json', json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

if ($dryRun) {
    echo "Dry run enabled — no DB writes will be performed. Saved sample to tmp/import_api_sample.json\n";
}

// Establish DB connection
try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Helpers
function listColumns(PDO $pdo, $table) {
    try {
        $stmt = $pdo->query("DESCRIBE `" . $table . "`");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(function($c){ return $c['Field']; }, $cols);
    } catch (Exception $e) {
        return null;
    }
}

function firstNonEmpty($row, $candidates) {
    foreach ($candidates as $k) {
        if (isset($row[$k]) && trim((string)$row[$k]) !== '') return trim((string)$row[$k]);
    }
    return null;
}

function slugify_local($text) {
    $text = preg_replace('~[^\\pL\\d]+~u', '-', $text);
    if (function_exists('iconv')) {
        $text = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text ?: 'n-a');
}

function findRow(PDO $pdo, $table, $where) {
    if (empty($where)) return null;
    $parts = [];
    $vals = [];
    foreach ($where as $k => $v) {
        $parts[] = "`$k` = ?";
        $vals[] = $v;
    }
    $sql = "SELECT * FROM `$table` WHERE " . implode(' AND ', $parts) . " LIMIT 1";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($vals);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        return null;
    }
}

function insertRow(PDO $pdo, $table, $data) {
    $keys = array_keys($data);
    $cols = array_map(function($k){ return "`$k`"; }, $keys);
    $placeholders = array_fill(0, count($keys), '?');
    $sql = "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($data));
    return $pdo->lastInsertId();
}

function updateRow(PDO $pdo, $table, $id, $data) {
    $parts = [];
    $vals = [];
    foreach ($data as $k => $v) {
        $parts[] = "`$k` = ?";
        $vals[] = $v;
    }
    $vals[] = $id;
    $sql = "UPDATE `$table` SET " . implode(', ', $parts) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($vals);
}

// Prepare table column caches
$tables = ['states','districts','tehsils','blocks','villages'];
$tableCols = [];
foreach ($tables as $t) {
    $c = listColumns($pdo, $t);
    $tableCols[$t] = $c ?: [];
}

// Map heuristics — candidate field names in API for each entity (include common snake_case and camelCase variants)
$candidates = [
    'state' => ['state_name','state','st_name','st_nm','state_name_en','stateNameEnglish','stateNameLocal'],
    'state_code' => ['state_code','st_code','state_cd','stateCode','stateCensus2011Code'],
    'district' => ['district_name','district','dist_name','dt_name','district_name_en','districtNameEnglish','districtNameLocal'],
    'district_code' => ['district_code','dist_code','district_cd','districtCode','districtCensus2011Code'],
    'tehsil' => ['subdistrict_name','subdistrict','tehsil','taluk','sub_division','sub_district_name','subdistrictname','subdistrictNameEnglish','subdistrictCode','subdistrictNameLocal','subdistrictNameEnglish'],
    'block' => ['block_name','block','blockname'],
    'village' => ['village_name','village','village_name_en','village_name_local','village_name_lg','villageNameEnglish','villageNameLocal'],
    'village_code' => ['village_code','village_cd','villageid','lgd_village_code','villageCode','villageCensus2011Code']
];

// Logging
$logFile = '/tmp/import_api.log';
file_put_contents($logFile, date('c') . " - import started\n", FILE_APPEND);

// resume file path
$resumeFile = __DIR__ . '/../tmp/import_offset.txt';
if ($resumeFlag && file_exists($resumeFile)) {
    $saved = (int)@file_get_contents($resumeFile);
    if ($saved) {
        $cliOffset = $saved;
        echo "Resuming from offset $cliOffset (from $resumeFile)\n";
    }
}

// Normalize $data into an array of records
$records = [];
if (is_array($data) && array_values($data) === $data) {
    $records = $data;
} elseif (is_array($data) && isset($data['records']) && is_array($data['records'])) {
    $records = $data['records'];
} elseif (is_array($data)) {
    // object-like: try to find an array inside
    foreach ($data as $v) {
        if (is_array($v)) { $records = $v; break; }
    }
}

if (empty($records)) {
    echo "No records found in API response. Sample saved to tmp/import_api_sample.json\n";
    exit(0);
}

// If user passed a small explicit limit (one-shot), use that as total count limit
$totalImported = 0;
$offset = $cliOffset;
$globalLimit = $cliLimit;

// Main batch loop
while (true) {
    // build paged URL (append or replace existing limit/offset params)
    $pagedUrl = $apiUrl;
    // ensure api-key remains if provided and not embedded
    $qs = [];
    // Append limit/offset directly; API already may accept them
    $qs[] = 'limit=' . $batchSize;
    $qs[] = 'offset=' . $offset;
    if ($apiToken) {
        // prefer api-key param name used by data.gov.in
        $qs[] = 'api-key=' . urlencode($apiToken);
    }
    // If original url already has ?, append
    if (strpos($pagedUrl, '?') !== false) {
        $pagedUrl .= '&' . implode('&', $qs);
    } else {
        $pagedUrl .= '?' . implode('&', $qs);
    }

    echo "Fetching batch at offset $offset (limit $batchSize)\n";
    // fetch
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $pagedUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($err) { echo "cURL error: $err\n"; file_put_contents($logFile, date('c')." - curl error: $err\n", FILE_APPEND); break; }
    if ($code < 200 || $code >= 400) { echo "HTTP error: $code\n"; file_put_contents($logFile, date('c')." - http $code for $pagedUrl\n", FILE_APPEND); break; }
    $json = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE) { echo "Invalid JSON: " . json_last_error_msg() . "\n"; file_put_contents($logFile, date('c')." - json error: " . json_last_error_msg() . "\n", FILE_APPEND); break; }

    // find records array
    if (isset($json['records']) && is_array($json['records'])) {
        $batchRecords = $json['records'];
    } elseif (is_array($json) && array_values($json) !== $json && isset($json['data']) && is_array($json['data'])) {
        $batchRecords = $json['data'];
    } elseif (is_array($json) && array_values($json) === $json) {
        $batchRecords = $json;
    } else {
        // fallback: try to extract first array
        $batchRecords = [];
        foreach ($json as $v) { if (is_array($v)) { $batchRecords = $v; break; } }
    }

    if (empty($batchRecords)) {
        echo "No more records at offset $offset. Stopping.\n";
        break;
    }

    echo "Processing " . count($batchRecords) . " records...\n";

    $rowCount = 0;
    foreach ($batchRecords as $rec) {
    $rowCount++;
    // extract fields using heuristics
    $stateName = firstNonEmpty($rec, $candidates['state']);
    $stateCode = firstNonEmpty($rec, $candidates['state_code']);
    $districtName = firstNonEmpty($rec, $candidates['district']);
    $districtCode = firstNonEmpty($rec, $candidates['district_code']);
    $tehsilName = firstNonEmpty($rec, $candidates['tehsil']);
    $blockName = firstNonEmpty($rec, $candidates['block']);
    $villageName = firstNonEmpty($rec, $candidates['village']);
    $villageCode = firstNonEmpty($rec, $candidates['village_code']);

    // Skip rows without minimal data
    if (!$stateName && !$districtName && !$villageName) {
        file_put_contents($logFile, date('c') . " - skipped row $rowCount (no key names)\n", FILE_APPEND);
        continue;
    }

    // Wrap in transaction per-row to keep consistency
    try {
        $pdo->beginTransaction();

        // STATES
        $stateId = null;
        if ($stateName) {
            $where = [];
            if ($stateCode && in_array('code', $tableCols['states'])) {
                $where['code'] = $stateCode;
            } elseif ($stateCode) {
                // try common column names
                foreach (['state_code','code','external_id','api_id'] as $col) {
                    if (in_array($col, $tableCols['states'])) { $where[$col] = $stateCode; break; }
                }
            }
            if (!$where) {
                // try by slug or name
                if (in_array('slug', $tableCols['states'])) {
                    $where['slug'] = slugify_local($stateName);
                } else {
                    $where['name'] = $stateName;
                }
            }
            $found = findRow($pdo, 'states', $where);
            if ($found) {
                $stateId = $found['id'];
            } else {
                $insert = [];
                if (in_array('name', $tableCols['states'])) $insert['name'] = $stateName;
                if (in_array('slug', $tableCols['states'])) $insert['slug'] = slugify_local($stateName);
                // prefer explicit column names
                foreach (['state_code','code','external_id','api_id'] as $col) {
                    if ($stateCode && in_array($col, $tableCols['states'])) { $insert[$col] = $stateCode; break; }
                }
                if ($insert) {
                    $stateId = insertRow($pdo, 'states', $insert);
                    file_put_contents($logFile, date('c') . " - inserted state: $stateName (id=$stateId)\n", FILE_APPEND);
                }
            }
        }

        // DISTRICTS
        $districtId = null;
        if ($districtName) {
            $where = [];
            if ($districtCode) {
                foreach (['district_code','code','external_id','api_id'] as $col) {
                    if (in_array($col, $tableCols['districts'])) { $where[$col] = $districtCode; break; }
                }
            }
            if (!$where) {
                if (in_array('slug', $tableCols['districts'])) $where['slug'] = slugify_local($districtName);
                else $where['name'] = $districtName;
                if ($stateId && in_array('state_id', $tableCols['districts'])) $where['state_id'] = $stateId;
            }
            $found = findRow($pdo, 'districts', $where);
            if ($found) {
                $districtId = $found['id'];
            } else {
                $insert = [];
                if (in_array('name', $tableCols['districts'])) $insert['name'] = $districtName;
                if (in_array('slug', $tableCols['districts'])) $insert['slug'] = slugify_local($districtName);
                if ($stateId && in_array('state_id', $tableCols['districts'])) $insert['state_id'] = $stateId;
                foreach (['district_code','code','external_id','api_id'] as $col) {
                    if ($districtCode && in_array($col, $tableCols['districts'])) { $insert[$col] = $districtCode; break; }
                }
                if ($insert) {
                    $districtId = insertRow($pdo, 'districts', $insert);
                    file_put_contents($logFile, date('c') . " - inserted district: $districtName (id=$districtId)\n", FILE_APPEND);
                }
            }
        }

        // TEHSILS / SUBDISTRICTS
        $tehsilId = null;
        if ($tehsilName) {
            $where = [];
            if (in_array('slug', $tableCols['tehsils'])) $where['slug'] = slugify_local($tehsilName);
            else $where['name'] = $tehsilName;
            if ($districtId && in_array('district_id', $tableCols['tehsils'])) $where['district_id'] = $districtId;
            $found = findRow($pdo, 'tehsils', $where);
            if ($found) {
                $tehsilId = $found['id'];
                // If we found a tehsil but its state_id is missing, update it
                if ($stateId && in_array('state_id', $tableCols['tehsils']) && (empty($found['state_id']) || $found['state_id'] === null)) {
                    try {
                        updateRow($pdo, 'tehsils', $found['id'], ['state_id' => $stateId]);
                        file_put_contents($logFile, date('c') . " - updated tehsil: $tehsilName (id={$found['id']}) set state_id={$stateId}\n", FILE_APPEND);
                    } catch (Exception $e) {
                        file_put_contents($logFile, date('c') . " - error updating tehsil state_id: " . $e->getMessage() . "\n", FILE_APPEND);
                    }
                }
            } else {
                $insert = [];
                if (in_array('name', $tableCols['tehsils'])) $insert['name'] = $tehsilName;
                if (in_array('slug', $tableCols['tehsils'])) $insert['slug'] = slugify_local($tehsilName);
                if ($districtId && in_array('district_id', $tableCols['tehsils'])) $insert['district_id'] = $districtId;
                if ($stateId && in_array('state_id', $tableCols['tehsils'])) $insert['state_id'] = $stateId;
                if ($insert) {
                    $tehsilId = insertRow($pdo, 'tehsils', $insert);
                    file_put_contents($logFile, date('c') . " - inserted tehsil: $tehsilName (id=$tehsilId)\n", FILE_APPEND);
                }
            }
        }

        // BLOCKS
        $blockId = null;
        if ($blockName) {
            $where = [];
            if (in_array('slug', $tableCols['blocks'])) $where['slug'] = slugify_local($blockName);
            else $where['name'] = $blockName;
            if ($tehsilId && in_array('tehsil_id', $tableCols['blocks'])) $where['tehsil_id'] = $tehsilId;
            elseif ($districtId && in_array('district_id', $tableCols['blocks'])) $where['district_id'] = $districtId;
            $found = findRow($pdo, 'blocks', $where);
            if ($found) {
                $blockId = $found['id'];
            } else {
                $insert = [];
                if (in_array('name', $tableCols['blocks'])) $insert['name'] = $blockName;
                if (in_array('slug', $tableCols['blocks'])) $insert['slug'] = slugify_local($blockName);
                if ($tehsilId && in_array('tehsil_id', $tableCols['blocks'])) $insert['tehsil_id'] = $tehsilId;
                if ($districtId && in_array('district_id', $tableCols['blocks'])) $insert['district_id'] = $districtId;
                if ($insert) {
                    $blockId = insertRow($pdo, 'blocks', $insert);
                    file_put_contents($logFile, date('c') . " - inserted block: $blockName (id=$blockId)\n", FILE_APPEND);
                }
            }
        }

        // VILLAGES
        if ($villageName) {
            // choose where clause: prefer village_code if exists in table
            $where = [];
            foreach (['village_code','code','external_id','api_id'] as $col) {
                if ($villageCode && in_array($col, $tableCols['villages'])) { $where[$col] = $villageCode; break; }
            }
            if (!$where) {
                if (in_array('slug', $tableCols['villages'])) $where['slug'] = slugify_local($villageName);
                else $where['name'] = $villageName;
                if ($blockId && in_array('block_id', $tableCols['villages'])) $where['block_id'] = $blockId;
                elseif ($districtId && in_array('district_id', $tableCols['villages'])) $where['district_id'] = $districtId;
            }
            $found = findRow($pdo, 'villages', $where);
            $vInsert = [];
            if (in_array('name', $tableCols['villages'])) $vInsert['name'] = $villageName;
            if (in_array('slug', $tableCols['villages'])) $vInsert['slug'] = slugify_local($villageName);
            if ($blockId && in_array('block_id', $tableCols['villages'])) $vInsert['block_id'] = $blockId;
            // ensure tehsil_id is stored when available
            if ($tehsilId && in_array('tehsil_id', $tableCols['villages'])) $vInsert['tehsil_id'] = $tehsilId;
            if ($districtId && in_array('district_id', $tableCols['villages'])) $vInsert['district_id'] = $districtId;
            if ($stateId && in_array('state_id', $tableCols['villages'])) $vInsert['state_id'] = $stateId;
            foreach (['village_code','code','external_id','api_id'] as $col) {
                if ($villageCode && in_array($col, $tableCols['villages'])) { $vInsert[$col] = $villageCode; break; }
            }
            // also store raw api id if available
            if (isset($rec['id']) && in_array('external_id', $tableCols['villages'])) $vInsert['external_id'] = $rec['id'];

            if ($found) {
                // update only if we have new fields
                updateRow($pdo, 'villages', $found['id'], $vInsert);
                file_put_contents($logFile, date('c') . " - updated village: $villageName (id={$found['id']})\n", FILE_APPEND);
            } else {
                $vid = insertRow($pdo, 'villages', $vInsert);
                file_put_contents($logFile, date('c') . " - inserted village: $villageName (id=$vid)\n", FILE_APPEND);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        file_put_contents($logFile, date('c') . " - error on row $rowCount: " . $e->getMessage() . "\n", FILE_APPEND);
        echo "Error on row $rowCount: " . $e->getMessage() . "\n";
        // continue with next record
    }
        // increment counters
        $rowCount++;
        $totalImported++;
        if ($globalLimit && $totalImported >= $globalLimit) break 2; // exit both loops
    }

    // update resume file with next offset
    $offset += count($batchRecords);
    file_put_contents($resumeFile, (string)$offset);
    file_put_contents($logFile, date('c') . " - batch completed offset now $offset\n", FILE_APPEND);

    // if fewer records than batchSize, we've reached the end
    if (count($batchRecords) < $batchSize) {
        echo "Last batch received (count < batchSize). Import complete.\n";
        break;
    }

    // polite pause
    usleep(300000); // 300ms
}

echo "Import finished. Total imported (processed) = $totalImported. Wrote logs to $logFile\n";

exit(0);
