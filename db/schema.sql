-- Schema for African Trade Awards voting
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS nominees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS votes (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  nominee_id INT NOT NULL,
  voter_name VARCHAR(255),
  voter_email VARCHAR(255),
  voter_ip VARCHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  FOREIGN KEY (nominee_id) REFERENCES nominees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed categories if empty
INSERT INTO categories (name, description)
SELECT * FROM (SELECT 'Trade Facilitator of the Year' AS name, 'Recognizing organizations that have significantly improved trade processes and reduced barriers to business across Africa.' AS description) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM categories LIMIT 1) LIMIT 1;

INSERT INTO categories (name, description) VALUES
('Export Excellence Award','Honoring companies that have demonstrated exceptional growth in export markets and international trade.'),
('African Market Integration Award','Celebrating businesses that have successfully expanded across multiple African markets and regions.'),
('Trade Innovation Award','Recognizing innovative approaches, technologies, and solutions that address trade challenges and opportunities.'),
('Financial Services for Trade','Honoring financial institutions that have developed exceptional products and services to support African trade.'),
('Young Trade Entrepreneur','Celebrating young business leaders making exceptional contributions to African trade and economic development.'),
('Digital Trade Solutions','Recognizing digital platforms and technologies that are transforming and enhancing African trade.'),
('Lifetime Achievement Award','Honoring individuals who have made significant and lasting contributions to African trade and development.')
ON DUPLICATE KEY UPDATE name = name;
