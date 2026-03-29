-- IPL Office Prediction Competition Database
-- Run this SQL to set up the database

CREATE DATABASE IF NOT EXISTS ipl_predictor;
USE ipl_predictor;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Fixtures table
CREATE TABLE fixtures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_number INT NOT NULL,
    team1 VARCHAR(100) NOT NULL,
    team2 VARCHAR(100) NOT NULL,
    match_date DATE NOT NULL,
    match_time TIME NOT NULL,
    venue VARCHAR(200),
    result VARCHAR(100) DEFAULT NULL,  -- NULL = not played, team name = winner, 'NR' = no result
    result_updated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Predictions table
CREATE TABLE predictions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fixture_id INT NOT NULL,
    predicted_winner VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_prediction (user_id, fixture_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (fixture_id) REFERENCES fixtures(id)
);

-- Points table (calculated after results)
CREATE TABLE points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fixture_id INT NOT NULL,
    points INT DEFAULT 0,
    prediction_correct TINYINT(1) DEFAULT 0,
    is_unique_win TINYINT(1) DEFAULT 0,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_points (user_id, fixture_id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (fixture_id) REFERENCES fixtures(id)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, display_name, is_admin) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 1);

-- Sample non-admin user (password: password)
INSERT INTO users (username, password, display_name, is_admin)
VALUES ('john', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 0);
