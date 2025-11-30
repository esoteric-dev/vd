-- Insert four demo villages for the tehsil 'Guntur Rural'
-- Idempotent: will create tehsil if missing (when district 'Guntur' exists) and will not duplicate village names.
-- Usage:
--   mysql -u root -p village_directory < scripts/insert_guntur_rural_villages.sql

USE village_directory;
START TRANSACTION;

-- Ensure tehsils table exists (should already in your schema)
CREATE TABLE IF NOT EXISTS tehsils (
    id INT PRIMARY KEY AUTO_INCREMENT,
    district_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    village_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ensure villages table exists (safe to create again if seed script already ran)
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

-- Find tehsil id for 'Guntur Rural' (case-sensitive match). If not found, try to create it under district 'Guntur'.
SET @tehsil_name = 'Guntur Rural';
SET @tehsil_id = (SELECT id FROM tehsils WHERE name = @tehsil_name LIMIT 1);

IF @tehsil_id IS NULL THEN
    SET @district_id = (SELECT id FROM districts WHERE name = 'Guntur' LIMIT 1);
    IF @district_id IS NOT NULL THEN
        -- create tehsil if missing
        INSERT INTO tehsils (district_id, name, village_count, created_at)
        SELECT @district_id, @tehsil_name, 0, NOW()
        FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM tehsils WHERE district_id = @district_id AND name = @tehsil_name);

        SET @tehsil_id = (SELECT id FROM tehsils WHERE name = @tehsil_name AND district_id = @district_id LIMIT 1);
    ELSE
        -- district not found, bail out with a message row (no ROLLBACK to keep safe)
        SELECT 'District Guntur not found; please create the district or adjust the script.' AS message;
    END IF;
END IF;

-- Only proceed if we have a tehsil id
IF @tehsil_id IS NOT NULL THEN
    -- Insert four villages (idempotent by name + tehsil)
    INSERT INTO villages (tehsil_id, name, population, created_at)
    SELECT @tehsil_id, CONCAT(@tehsil_name, ' - Village 1'), 150, NOW()
    FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM villages WHERE tehsil_id = @tehsil_id AND name = CONCAT(@tehsil_name, ' - Village 1'));

    INSERT INTO villages (tehsil_id, name, population, created_at)
    SELECT @tehsil_id, CONCAT(@tehsil_name, ' - Village 2'), 120, NOW()
    FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM villages WHERE tehsil_id = @tehsil_id AND name = CONCAT(@tehsil_name, ' - Village 2'));

    INSERT INTO villages (tehsil_id, name, population, created_at)
    SELECT @tehsil_id, CONCAT(@tehsil_name, ' - Village 3'), 200, NOW()
    FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM villages WHERE tehsil_id = @tehsil_id AND name = CONCAT(@tehsil_name, ' - Village 3'));

    INSERT INTO villages (tehsil_id, name, population, created_at)
    SELECT @tehsil_id, CONCAT(@tehsil_name, ' - Village 4'), 90, NOW()
    FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM villages WHERE tehsil_id = @tehsil_id AND name = CONCAT(@tehsil_name, ' - Village 4'));

    -- Update tehsil village_count
    UPDATE tehsils t SET t.village_count = (
        SELECT COALESCE(COUNT(*),0) FROM villages v WHERE v.tehsil_id = t.id
    ) WHERE t.id = @tehsil_id;

    SELECT 'Inserted/verified 4 villages for tehsil id' AS message, @tehsil_id AS tehsil_id;
END IF;

COMMIT;
