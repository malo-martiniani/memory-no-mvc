CREATE DATABASE IF NOT EXISTS memory;
USE memory;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    moves INT NOT NULL,
    played_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Requête pour récupérer les meilleurs scores (Top 10)
-- SELECT u.username, s.moves, s.played_at 
-- FROM scores s 
-- JOIN users u ON s.user_id = u.id 
-- ORDER BY s.moves ASC 
-- LIMIT 10;