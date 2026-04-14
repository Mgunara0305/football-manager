-- Football Manager Database Setup
-- Run this file once to create all tables

CREATE DATABASE IF NOT EXISTS football_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE football_manager;

-- Players table
CREATE TABLE IF NOT EXISTS players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    position ENUM('Goalkeeper','Defender','Midfielder','Forward') NOT NULL,
    jersey_number INT,
    contact VARCHAR(20),
    email VARCHAR(100),
    date_of_birth DATE,
    joined_date DATE DEFAULT (CURRENT_DATE),
    status ENUM('Active','Inactive','Injured') DEFAULT 'Active',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Matches table
CREATE TABLE IF NOT EXISTS matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    opponent VARCHAR(100) NOT NULL,
    match_date DATE NOT NULL,
    match_time TIME,
    location VARCHAR(150),
    home_away ENUM('Home','Away','Neutral') DEFAULT 'Home',
    status ENUM('Scheduled','Completed','Cancelled','Postponed') DEFAULT 'Scheduled',
    goals_for INT DEFAULT 0,
    goals_against INT DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Training sessions table
CREATE TABLE IF NOT EXISTS training (
    id INT AUTO_INCREMENT PRIMARY KEY,
    training_date DATE NOT NULL,
    training_time TIME,
    location VARCHAR(150),
    topic VARCHAR(200),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Player availability per match
CREATE TABLE IF NOT EXISTS availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    match_id INT NOT NULL,
    status ENUM('Available','Unavailable','Maybe') DEFAULT 'Available',
    reason VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    UNIQUE KEY unique_availability (player_id, match_id)
);

-- Training attendance
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    training_id INT NOT NULL,
    present TINYINT(1) DEFAULT 0,
    notes VARCHAR(255),
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (training_id) REFERENCES training(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (player_id, training_id)
);

-- Match statistics per player
CREATE TABLE IF NOT EXISTS match_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    match_id INT NOT NULL,
    goals INT DEFAULT 0,
    assists INT DEFAULT 0,
    yellow_cards INT DEFAULT 0,
    red_cards INT DEFAULT 0,
    minutes_played INT DEFAULT 0,
    rating DECIMAL(3,1),
    notes VARCHAR(255),
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    UNIQUE KEY unique_match_stats (player_id, match_id)
);

-- Sample data
INSERT INTO players (name, position, jersey_number, contact, status) VALUES
('John Moyo', 'Goalkeeper', 1, '+263771000001', 'Active'),
('Tendai Chikwanda', 'Defender', 4, '+263771000002', 'Active'),
('Brian Mutasa', 'Defender', 5, '+263771000003', 'Active'),
('Farai Dube', 'Midfielder', 8, '+263771000004', 'Active'),
('Takudzwa Mhaka', 'Midfielder', 10, '+263771000005', 'Active'),
('Kudakwashe Ncube', 'Forward', 9, '+263771000006', 'Active'),
('Simba Chirwa', 'Forward', 11, '+263771000007', 'Injured');

INSERT INTO matches (opponent, match_date, match_time, location, home_away, status) VALUES
('Dynamos FC', DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY), '15:00:00', 'Rufaro Stadium', 'Home', 'Scheduled'),
('CAPS United', DATE_ADD(CURRENT_DATE, INTERVAL 14 DAY), '14:00:00', 'National Sports Stadium', 'Away', 'Scheduled');

INSERT INTO training (training_date, training_time, location, topic) VALUES
(DATE_ADD(CURRENT_DATE, INTERVAL 2 DAY), '17:00:00', 'Main Training Ground', 'Tactical Shape & Set Pieces'),
(DATE_ADD(CURRENT_DATE, INTERVAL 4 DAY), '17:00:00', 'Main Training Ground', 'Fitness & Recovery');

SELECT 'Database setup complete!' AS message;
