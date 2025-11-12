<?php
/**
 * Database Migration Script
 * Run this file once to update your database schema
 * 
 * Usage: php db/migrate.php
 * Or access via browser: http://your-domain/db/migrate.php
 */

require __DIR__ . '/../api/db.php';

function columnExists($conn, $table, $column) {
  $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
  return $result->num_rows > 0;
}

function tableExists($conn, $table) {
  $result = $conn->query("SHOW TABLES LIKE '$table'");
  return $result->num_rows > 0;
}

function indexExists($conn, $table, $index) {
  $result = $conn->query("SHOW INDEX FROM `$table` WHERE Key_name = '$index'");
  return $result->num_rows > 0;
}

$conn = get_db();
$errors = [];
$success = [];

echo "<h1>Database Migration</h1>";
echo "<pre>";

// Enhanced nominees table
$nomineeColumns = [
  'image_url' => "VARCHAR(500) NULL",
  'bio' => "TEXT NULL",
  'website' => "VARCHAR(255) NULL",
  'country' => "VARCHAR(100) NULL",
  'company_name' => "VARCHAR(255) NULL",
  'contact_email' => "VARCHAR(255) NULL",
  'status' => "ENUM('pending', 'approved', 'rejected') DEFAULT 'approved'",
  'submitted_by_email' => "VARCHAR(255) NULL",
  'submitted_at' => "TIMESTAMP NULL",
  'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

foreach ($nomineeColumns as $col => $def) {
  if (!columnExists($conn, 'nominees', $col)) {
    try {
      $conn->query("ALTER TABLE nominees ADD COLUMN `$col` $def");
      $success[] = "Added column nominees.$col";
    } catch (Exception $e) {
      $errors[] = "Failed to add nominees.$col: " . $e->getMessage();
    }
  }
}

// Enhanced categories table
$categoryColumns = [
  'image_url' => "VARCHAR(500) NULL",
  'year' => "INT DEFAULT YEAR(CURDATE())",
  'voting_start' => "DATETIME NULL",
  'voting_end' => "DATETIME NULL",
  'results_announced' => "BOOLEAN DEFAULT FALSE",
  'status' => "ENUM('draft', 'open', 'closed', 'completed') DEFAULT 'open'"
];

foreach ($categoryColumns as $col => $def) {
  if (!columnExists($conn, 'categories', $col)) {
    try {
      $conn->query("ALTER TABLE categories ADD COLUMN `$col` $def");
      $success[] = "Added column categories.$col";
    } catch (Exception $e) {
      $errors[] = "Failed to add categories.$col: " . $e->getMessage();
    }
  }
}

// Enhanced votes table
$voteColumns = [
  'verification_token' => "VARCHAR(64) UNIQUE NULL",
  'verified' => "BOOLEAN DEFAULT FALSE",
  'verified_at' => "TIMESTAMP NULL",
  'user_agent' => "TEXT NULL"
];

foreach ($voteColumns as $col => $def) {
  if (!columnExists($conn, 'votes', $col)) {
    try {
      $conn->query("ALTER TABLE votes ADD COLUMN `$col` $def");
      $success[] = "Added column votes.$col";
    } catch (Exception $e) {
      $errors[] = "Failed to add votes.$col: " . $e->getMessage();
    }
  }
}

// Create indexes
$indexes = [
  ['votes', 'idx_votes_verified', 'verified'],
  ['votes', 'idx_votes_token', 'verification_token'],
  ['nominees', 'idx_nominees_status', 'status'],
  ['categories', 'idx_categories_year', 'year']
];

foreach ($indexes as $idx) {
  list($table, $name, $column) = $idx;
  if (!indexExists($conn, $table, $name)) {
    try {
      $conn->query("CREATE INDEX `$name` ON `$table` (`$column`)");
      $success[] = "Created index $name";
    } catch (Exception $e) {
      $errors[] = "Failed to create index $name: " . $e->getMessage();
    }
  }
}

// Create nominations table
if (!tableExists($conn, 'nominations')) {
  try {
    $conn->query("CREATE TABLE nominations (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $success[] = "Created table nominations";
  } catch (Exception $e) {
    $errors[] = "Failed to create nominations table: " . $e->getMessage();
  }
}

// Create winners table
if (!tableExists($conn, 'winners')) {
  try {
    $conn->query("CREATE TABLE winners (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $success[] = "Created table winners";
  } catch (Exception $e) {
    $errors[] = "Failed to create winners table: " . $e->getMessage();
  }
}

// Create admin_credentials table
if (!tableExists($conn, 'admin_credentials')) {
  try {
    $conn->query("CREATE TABLE admin_credentials (
      id INT AUTO_INCREMENT PRIMARY KEY,
      username VARCHAR(100) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      last_login TIMESTAMP NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $success[] = "Created table admin_credentials";
    
    // Insert default admin (password: admin123)
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $conn->query("INSERT INTO admin_credentials (username, password_hash) VALUES ('admin', '$hash')");
    $success[] = "Created default admin account (username: admin, password: admin123)";
  } catch (Exception $e) {
    $errors[] = "Failed to create admin_credentials table: " . $e->getMessage();
  }
}

echo "\n=== Migration Results ===\n\n";
echo "SUCCESS:\n";
foreach ($success as $msg) {
  echo "✓ $msg\n";
}

if (!empty($errors)) {
  echo "\nERRORS:\n";
  foreach ($errors as $msg) {
    echo "✗ $msg\n";
  }
} else {
  echo "\n✓ Migration completed successfully!\n";
}

echo "</pre>";
?>

