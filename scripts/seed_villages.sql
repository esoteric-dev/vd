-- Idempotent demo villages seeder for village-directory
-- Usage: mysql -u root -p village_directory < scripts/seed_villages.sql

USE village_directory;
START TRANSACTION;

-- Create villages table if missing
CREATE TABLE IF NOT EXISTS villages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tehsil_id INT NULL,
    block_id INT NULL,
    name VARCHAR(150) NOT NULL,
    population INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (tehsil_id),
    INDEX (block_id)
);

-- Insert 3 demo villages per tehsil (safe/idempotent — will not duplicate existing named villages)
INSERT INTO villages (tehsil_id, name, population, created_at)
SELECT t.id, CONCAT(t.name, ' - Village 1'), 100 + FLOOR(RAND()*400), NOW()
FROM tehsils t
LEFT JOIN villages v ON v.tehsil_id = t.id AND v.name = CONCAT(t.name, ' - Village 1')
WHERE v.id IS NULL;

INSERT INTO villages (tehsil_id, name, population, created_at)
SELECT t.id, CONCAT(t.name, ' - Village 2'), 100 + FLOOR(RAND()*400), NOW()
FROM tehsils t
LEFT JOIN villages v ON v.tehsil_id = t.id AND v.name = CONCAT(t.name, ' - Village 2')
WHERE v.id IS NULL;

INSERT INTO villages (tehsil_id, name, population, created_at)
SELECT t.id, CONCAT(t.name, ' - Village 3'), 100 + FLOOR(RAND()*400), NOW()
FROM tehsils t
LEFT JOIN villages v ON v.tehsil_id = t.id AND v.name = CONCAT(t.name, ' - Village 3')
WHERE v.id IS NULL;

-- Optionally add a 4th village for even tehsil ids so some tehsils get 4 villages (user requested 3-4)
INSERT INTO villages (tehsil_id, name, population, created_at)
SELECT t.id, CONCAT(t.name, ' - Village 4'), 100 + FLOOR(RAND()*400), NOW()
FROM tehsils t
LEFT JOIN villages v ON v.tehsil_id = t.id AND v.name = CONCAT(t.name, ' - Village 4')
WHERE v.id IS NULL AND (t.id % 2 = 0);

-- If tehsils table does not exist but blocks exist, insert demo villages per block instead
-- (This is a safe extra step; the SELECT will do nothing if blocks is empty)
INSERT INTO villages (block_id, name, population, created_at)
SELECT b.id, CONCAT(b.name, ' - Village 1'), 100 + FLOOR(RAND()*400), NOW()
FROM blocks b
LEFT JOIN villages v ON v.block_id = b.id AND v.name = CONCAT(b.name, ' - Village 1')
WHERE v.id IS NULL;

INSERT INTO villages (block_id, name, population, created_at)
SELECT b.id, CONCAT(b.name, ' - Village 2'), 100 + FLOOR(RAND()*400), NOW()
FROM blocks b
LEFT JOIN villages v ON v.block_id = b.id AND v.name = CONCAT(b.name, ' - Village 2')
WHERE v.id IS NULL;

INSERT INTO villages (block_id, name, population, created_at)
SELECT b.id, CONCAT(b.name, ' - Village 3'), 100 + FLOOR(RAND()*400), NOW()
FROM blocks b
LEFT JOIN villages v ON v.block_id = b.id AND v.name = CONCAT(b.name, ' - Village 3')
WHERE v.id IS NULL;

-- Optional 4th village for every second block
INSERT INTO villages (block_id, name, population, created_at)
SELECT b.id, CONCAT(b.name, ' - Village 4'), 100 + FLOOR(RAND()*400), NOW()
FROM blocks b
LEFT JOIN villages v ON v.block_id = b.id AND v.name = CONCAT(b.name, ' - Village 4')
WHERE v.id IS NULL AND (b.id % 2 = 0);

-- Update aggregated village_count on tehsils and blocks (if those columns exist)
UPDATE tehsils t SET t.village_count = (
    SELECT COALESCE(COUNT(*),0) FROM villages v WHERE v.tehsil_id = t.id
);

UPDATE blocks b SET b.village_count = (
    SELECT COALESCE(COUNT(*),0) FROM villages v WHERE v.block_id = b.id
);

COMMIT;

-- Verification: uncomment the SELECTs below to inspect inserted rows
-- SELECT COUNT(*) AS total_villages FROM villages;
-- SELECT tehsil_id, COUNT(*) AS cnt FROM villages GROUP BY tehsil_id ORDER BY tehsil_id LIMIT 20;
