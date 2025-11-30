// ============================================
// FILE: database.sql
// ============================================
CREATE DATABASE IF NOT EXISTS village_directory;
USE village_directory;

CREATE TABLE states (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE districts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    state_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    tehsil_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (state_id) REFERENCES states(id)
);

CREATE TABLE tehsils (
    id INT PRIMARY KEY AUTO_INCREMENT,
    district_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    village_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (district_id) REFERENCES districts(id)
);

CREATE TABLE blocks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    district_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    village_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (district_id) REFERENCES districts(id)
);

-- Sample Data
INSERT INTO states (name, code) VALUES 
('Uttar Pradesh', 'UP'),
('Maharashtra', 'MH'),
('Rajasthan', 'RJ'),
('Andhra Pradesh', 'AP'),
('Gujarat', 'GJ'),
('Bihar', 'BR');

INSERT INTO districts (state_id, name, tehsil_count) VALUES 
(1, 'Lucknow', 4),
(1, 'Varanasi', 8),
(2, 'Mumbai', 3),
(2, 'Pune', 15),
(3, 'Jaipur', 13),
(4, 'Guntur', 58);

INSERT INTO blocks (district_id, name, village_count) VALUES 
(1, 'Malihabad', 120),
(1, 'Mohanlalganj', 95),
(2, 'Pindra', 145),
(3, 'Kurla', 45),
(4, 'Haveli', 178),
(5, 'Amber', 92);

-- Demo tehsils (sub-districts) for Guntur (state_id 4 -> district Guntur)
-- Note: district id for Guntur in the sample inserts above will be 6
INSERT INTO tehsils (district_id, name, village_count) VALUES
(6, 'Guntur Urban', 40),
(6, 'Guntur Rural', 120),
(6, 'Tenali', 80),
(6, 'Ponnur', 50);