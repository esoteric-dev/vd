<?php
// scripts/migrate_add_foreign_keys.php
// Safely add missing FK/id columns to villages and add indexes/optional FKs.
require_once __DIR__ . "/../config.php";
try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

function colExists($pdo, $table, $col) {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$col]);
        return (bool)$stmt->fetch();
    } catch (Exception $e) { return false; }
}

// Ensure villages table exists; if not, create a sensible schema
$table = 'villages';
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($table, $tables)) {
    echo "Table `$table` not found — creating new table.\n";
    $create = <<<SQL
CREATE TABLE `villages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tehsil_id` INT NULL,
  `block_id` INT NULL,
  `district_id` INT NULL,
  `state_id` INT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NULL,
  `population` INT DEFAULT 0,
  `external_id` VARCHAR(128) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
    try {
        $pdo->exec($create);
        echo "Created `$table` table.\n";
    } catch (Exception $e) {
        echo "Failed to create table `$table`: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    // table exists — add missing columns
    $changes = [];
    if (!colExists($pdo, $table, 'state_id')) {
        $changes[] = "ADD COLUMN state_id INT NULL";
    }
    if (!colExists($pdo, $table, 'district_id')) {
        $changes[] = "ADD COLUMN district_id INT NULL";
    }
    if (!colExists($pdo, $table, 'external_id')) {
        $changes[] = "ADD COLUMN external_id VARCHAR(128) NULL";
    }
    if (!colExists($pdo, $table, 'slug')) {
        $changes[] = "ADD COLUMN slug VARCHAR(255) NULL";
    }
    if (!empty($changes)) {
        $sql = "ALTER TABLE `$table` " . implode(', ', $changes);
        echo "Running: $sql\n";
        try {
            $pdo->exec($sql);
            echo "Columns added.\n";
        } catch (Exception $e) {
            echo "Failed to alter table: " . $e->getMessage() . "\n";
            exit(1);
        }
    } else {
        echo "No schema changes needed for `$table`.\n";
    }
}

// Add indexes
$indexes = [
    "CREATE INDEX idx_villages_state_id ON villages(state_id)",
    "CREATE INDEX idx_villages_district_id ON villages(district_id)",
    "CREATE INDEX idx_villages_tehsil_id ON villages(tehsil_id)",
    "CREATE INDEX idx_villages_external_id ON villages(external_id)",
];
foreach ($indexes as $ix) {
    try {
        $pdo->exec($ix);
    } catch (Exception $e) {
        // ignore if exists
    }
}

// Try to add FK constraints (best-effort)
try {
    // detect engine and presence of parent tables
    $hasStates = (bool)$pdo->query("SHOW TABLES LIKE 'states'")->fetch();
    $hasDistricts = (bool)$pdo->query("SHOW TABLES LIKE 'districts'")->fetch();
    $hasTehsils = (bool)$pdo->query("SHOW TABLES LIKE 'tehsils'")->fetch();
    if ($hasStates) {
        try { $pdo->exec("ALTER TABLE villages ADD CONSTRAINT fk_vil_state FOREIGN KEY (state_id) REFERENCES states(id)"); } catch (Exception $e) { }
    }
    if ($hasDistricts) {
        try { $pdo->exec("ALTER TABLE villages ADD CONSTRAINT fk_vil_district FOREIGN KEY (district_id) REFERENCES districts(id)"); } catch (Exception $e) { }
    }
    if ($hasTehsils) {
        try { $pdo->exec("ALTER TABLE villages ADD CONSTRAINT fk_vil_tehsil FOREIGN KEY (tehsil_id) REFERENCES tehsils(id)"); } catch (Exception $e) { }
    }
} catch (Exception $e) {
    // ignore FK errors
}

echo "Migration complete.\n";
exit(0);
