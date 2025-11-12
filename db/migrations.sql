-- Enhanced database schema for ATC Awards
-- Run this file to update your database

-- Enhanced nominees table
ALTER TABLE nominees 
ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL,
ADD COLUMN IF NOT EXISTS bio TEXT NULL,
ADD COLUMN IF NOT EXISTS website VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS country VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS company_name VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS contact_email VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
ADD COLUMN IF NOT EXISTS submitted_by_email VARCHAR(255) NULL,
ADD COLUMN IF NOT EXISTS submitted_at TIMESTAMP NULL,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Enhanced categories table
ALTER TABLE categories 
ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL,
ADD COLUMN IF NOT EXISTS year INT DEFAULT YEAR(CURDATE()),
ADD COLUMN IF NOT EXISTS voting_start DATETIME NULL,
ADD COLUMN IF NOT EXISTS voting_end DATETIME NULL,
ADD COLUMN IF NOT EXISTS results_announced BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS status ENUM('draft', 'open', 'closed', 'completed') DEFAULT 'open';

-- Enhanced votes table
ALTER TABLE votes 
ADD COLUMN IF NOT EXISTS verification_token VARCHAR(64) UNIQUE NULL,
ADD COLUMN IF NOT EXISTS verified BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL,
ADD COLUMN IF NOT EXISTS user_agent TEXT NULL;

-- Create indexes for faster lookups
CREATE INDEX IF NOT EXISTS idx_votes_verified ON votes(verified);
CREATE INDEX IF NOT EXISTS idx_votes_token ON votes(verification_token);
CREATE INDEX IF NOT EXISTS idx_nominees_status ON nominees(status);
CREATE INDEX IF NOT EXISTS idx_categories_year ON categories(year);

-- New nominations table
CREATE TABLE IF NOT EXISTS nominations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  nominee_name VARCHAR(255) NOT NULL,
  company_name VARCHAR(255) NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(50) NULL,
  website VARCHAR(255) NULL,
  bio TEXT NULL,
  country VARCHAR(100) NULL,
  image_url VARCHAR(500) NULL,
  status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  admin_notes TEXT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  reviewed_at TIMESTAMP NULL,
  reviewed_by VARCHAR(255) NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- New winners table
CREATE TABLE IF NOT EXISTS winners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  year INT NOT NULL,
  category_id INT NOT NULL,
  nominee_id INT NOT NULL,
  rank INT DEFAULT 1,
  vote_count INT NULL,
  announced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  FOREIGN KEY (nominee_id) REFERENCES nominees(id) ON DELETE CASCADE,
  UNIQUE KEY unique_winner (year, category_id, rank),
  INDEX idx_year (year),
  INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin credentials table (simple single admin)
CREATE TABLE IF NOT EXISTS admin_credentials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin (password: admin123 - CHANGE THIS!)
-- Password hash for 'admin123'
INSERT INTO admin_credentials (username, password_hash) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE username=username;

