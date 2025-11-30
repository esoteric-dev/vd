<?php
// Simple router for pretty permalinks. Use with: php -S localhost:8000 router.php
// It will serve static files if present, otherwise map paths to the detail pages.
require_once __DIR__ . '/config.php';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__ . $uri;

// Let the built-in server serve the requested resource if it exists
if ($uri !== '/' && file_exists($file)) {
    return false;
}

$parts = array_values(array_filter(explode('/', trim($uri, '/'))));

// Route based on number of parts
try {
    $conn = getDB();
} catch (Exception $e) {
    // DB connection failure handled by getDB()
}

if (count($parts) === 0) {
    include __DIR__ . '/index.php';
    exit;
}

// Top-level special pages (global listings)
$top = $parts[0];
$specialPages = [
    'all-districts' => __DIR__ . '/all-districts.php',
    'all-tehsils' => __DIR__ . '/all-tehsils.php',
    'all-blocks' => __DIR__ . '/all-blocks.php',
    'all-villages' => __DIR__ . '/all-villages.php',
];

if (isset($specialPages[$top]) && count($parts) === 1) {
    include $specialPages[$top];
    exit;
}

// helper to find row by slug among a table and optional parent constraint
function findBySlug($conn, $table, $slug, $parentCol = null, $parentId = null) {
    // Prefer an indexed lookup by `slug` column if present to avoid loading entire tables into memory
    try {
        $hasSlug = (bool) $conn->query("SHOW COLUMNS FROM `" . str_replace('`','',$table) . "` LIKE 'slug'")->fetchColumn();
    } catch (Exception $e) {
        $hasSlug = false;
    }

    if ($hasSlug) {
        $stmt = $conn->prepare("SELECT * FROM `" . str_replace('`','',$table) . "` WHERE slug = ? LIMIT 1");
        $stmt->execute([$slug]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            if ($parentCol === null || $parentId === null) return $r;
            if (isset($r[$parentCol]) && (int)$r[$parentCol] === (int)$parentId) return $r;
        }
    }

    // Fallback: try to match by name. Convert slug back to a likely name candidate (replace dashes with spaces)
    $nameCandidate = str_replace('-', ' ', $slug);
    $stmt = $conn->prepare("SELECT * FROM `" . str_replace('`','',$table) . "` WHERE LOWER(name) = LOWER(?) LIMIT 5");
    $stmt->execute([$nameCandidate]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        if ($parentCol === null || $parentId === null) return $r;
        if (isset($r[$parentCol]) && (int)$r[$parentCol] === (int)$parentId) return $r;
    }

    // As a last resort, try a LIKE match (limited)
    $stmt = $conn->prepare("SELECT * FROM `" . str_replace('`','',$table) . "` WHERE name LIKE ? LIMIT 1");
    $stmt->execute(['%' . $nameCandidate . '%']);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($r) {
        if ($parentCol === null || $parentId === null) return $r;
        if (isset($r[$parentCol]) && (int)$r[$parentCol] === (int)$parentId) return $r;
    }

    return null;
}

// state
$stateSlug = $parts[0];
$stateRow = findBySlug($conn, 'states', $stateSlug);
if (!$stateRow) {
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Not Found</h1><p>State not found: " . htmlspecialchars($stateSlug) . "</p>";
    exit;
}

if (count($parts) === 1) {
    // include state detail with id
    $_GET['id'] = $stateRow['id'];
    include __DIR__ . '/state-detail.php';
    exit;
}

// district
$districtSlug = $parts[1];
$districtRow = findBySlug($conn, 'districts', $districtSlug, 'state_id', $stateRow['id']);
if (!$districtRow) {
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Not Found</h1><p>District not found: " . htmlspecialchars($districtSlug) . "</p>";
    exit;
}

if (count($parts) === 2) {
    $_GET['id'] = $districtRow['id'];
    include __DIR__ . '/district-detail.php';
    exit;
}

// tehsil / sub-district
$tehsilSlug = $parts[2];
$tehsilRow = findBySlug($conn, 'tehsils', $tehsilSlug, 'district_id', $districtRow['id']);
if (!$tehsilRow) {
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Not Found</h1><p>Sub-district not found: " . htmlspecialchars($tehsilSlug) . "</p>";
    exit;
}

if (count($parts) === 3) {
    $_GET['id'] = $tehsilRow['id'];
    include __DIR__ . '/tehsil-detail.php';
    exit;
}

// village
$villageSlug = $parts[3];
// try villages table
$vRows = $conn->query("SELECT * FROM villages")->fetchAll(PDO::FETCH_ASSOC);
$vFound = null;
foreach ($vRows as $v) {
    if (isset($v['name']) && slugify($v['name']) === $villageSlug) {
        // if tehsil_id present ensure it matches, otherwise accept
        if (isset($v['tehsil_id']) && $v['tehsil_id'] == $tehsilRow['id']) {
            $vFound = $v; break;
        }
        if (empty($v['tehsil_id'])) {
            $vFound = $v; break;
        }
    }
}

if (!$vFound) {
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Not Found</h1><p>Village not found: " . htmlspecialchars($villageSlug) . "</p>";
    exit;
}

$_GET['id'] = $vFound['id'];
include __DIR__ . '/village-detail.php';
exit;
