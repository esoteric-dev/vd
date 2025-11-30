<?php
// scripts/migrate_schema.php
// Create canonical schema for states, districts, tehsils, blocks, villages with FKs.
require_once __DIR__ . "/../config.php";
try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$sqls = [];

$sqls[] = "CREATE TABLE IF NOT EXISTS `states` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(32) DEFAULT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `external_id` VARCHAR(128) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_states_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sqls[] = "CREATE TABLE IF NOT EXISTS `districts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `state_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `code` VARCHAR(64) DEFAULT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `external_id` VARCHAR(128) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_districts_state` (`state_id`),
  UNIQUE KEY `uq_state_code` (`state_id`,`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sqls[] = "CREATE TABLE IF NOT EXISTS `tehsils` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `district_id` INT UNSIGNED DEFAULT NULL,
  `state_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `external_id` VARCHAR(128) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_tehsils_district` (`district_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sqls[] = "CREATE TABLE IF NOT EXISTS `blocks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tehsil_id` INT UNSIGNED DEFAULT NULL,
  `district_id` INT UNSIGNED DEFAULT NULL,
  `state_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `external_id` VARCHAR(128) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_blocks_tehsil` (`tehsil_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sqls[] = "CREATE TABLE IF NOT EXISTS `villages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tehsil_id` INT UNSIGNED DEFAULT NULL,
  `block_id` INT UNSIGNED DEFAULT NULL,
  `district_id` INT UNSIGNED DEFAULT NULL,
  `state_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) DEFAULT NULL,
  `external_id` VARCHAR(128) DEFAULT NULL,
  `population` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_villages_tehsil` (`tehsil_id`),
  KEY `idx_villages_block` (`block_id`),
  KEY `idx_villages_district` (`district_id`),
  KEY `idx_villages_state` (`state_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Execute creation statements
foreach ($sqls as $s) {
    try {
        $pdo->exec($s);
    } catch (Exception $e) {
        echo "Error executing statement: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Add foreign keys (best-effort; ignore if already present)
$fks = [
    "ALTER TABLE districts ADD CONSTRAINT fk_districts_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE tehsils ADD CONSTRAINT fk_tehsils_district FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE tehsils ADD CONSTRAINT fk_tehsils_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE blocks ADD CONSTRAINT fk_blocks_tehsil FOREIGN KEY (tehsil_id) REFERENCES tehsils(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE blocks ADD CONSTRAINT fk_blocks_district FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE blocks ADD CONSTRAINT fk_blocks_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE villages ADD CONSTRAINT fk_villages_tehsil FOREIGN KEY (tehsil_id) REFERENCES tehsils(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE villages ADD CONSTRAINT fk_villages_block FOREIGN KEY (block_id) REFERENCES blocks(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE villages ADD CONSTRAINT fk_villages_district FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL ON UPDATE CASCADE",
    "ALTER TABLE villages ADD CONSTRAINT fk_villages_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL ON UPDATE CASCADE",
];

foreach ($fks as $fk) {
    try {
        $pdo->exec($fk);
    } catch (Exception $e) {
        // ignore fk errors (already exists or unsupported)
    }
}

echo "Schema migration complete. Tables: states,districts,tehsils,blocks,villages\n";
exit(0);
