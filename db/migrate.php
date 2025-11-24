<?php
/**
 * Database Migration Script
 * Run this file once to update your database schema
 * 
 * Usage: php db/migrate.php
 * Or access via browser: http://your-domain/db/migrate.php
 */

// Set content type to HTML for better error display
header('Content-Type: text/html; charset=utf-8');

// Load configuration first
$config_path = __DIR__ . '/../config.php';
if (!file_exists($config_path)) {
  die("<h1>Error</h1><p>config.php not found! Please create it first.</p>");
}

require_once $config_path;

// Get database credentials
$DB_HOST = defined('DB_HOST') ? DB_HOST : 'localhost';
$DB_USER = defined('DB_USER') ? DB_USER : 'root';
$DB_PASS = defined('DB_PASS') ? DB_PASS : '';
$DB_NAME = defined('DB_NAME') ? DB_NAME : 'atc_awards';

// Disable error reporting for connection attempts
mysqli_report(MYSQLI_REPORT_OFF);

// Try to connect directly first to get better error messages
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
  // If database doesn't exist, try to create it
  $conn_raw = @new mysqli($DB_HOST, $DB_USER, $DB_PASS);
  if ($conn_raw->connect_error) {
    echo "<h1>Database Connection Error</h1>";
    echo "<div style='background: #ffebee; padding: 20px; border-radius: 5px; margin: 20px;'>";
    echo "<strong>Error:</strong> " . htmlspecialchars($conn_raw->connect_error) . "<br><br>";
    echo "<strong>Configuration:</strong><br>";
    echo "Host: " . htmlspecialchars($DB_HOST) . "<br>";
    echo "User: " . htmlspecialchars($DB_USER) . "<br>";
    echo "Database: " . htmlspecialchars($DB_NAME) . "<br><br>";
    echo "<strong>Possible solutions:</strong><ul>";
    echo "<li>Verify your database credentials in <code>config.php</code></li>";
    echo "<li>Check with your hosting provider for the correct database host (it might not be 'localhost')</li>";
    echo "<li>Ensure the database user exists and has proper permissions</li>";
    echo "<li>Try running <a href='test-connection.php'>test-connection.php</a> to diagnose the issue</li>";
    echo "</ul></div>";
    echo "<p><a href='test-connection.php'>← Run Connection Test</a></p>";
    exit;
  }
  
  // Try to create database (use backticks for database name with hyphens)
  $escaped_db_name = $conn_raw->real_escape_string($DB_NAME);
  $conn_raw->query("CREATE DATABASE IF NOT EXISTS `$escaped_db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  $conn_raw->close();
  
  // Try connecting again (use backticks in connection)
  $conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  if ($conn->connect_error) {
    echo "<h1>Database Connection Error</h1>";
    echo "<div style='background: #ffebee; padding: 20px; border-radius: 5px; margin: 20px;'>";
    echo "<strong>Error:</strong> " . htmlspecialchars($conn->connect_error) . "<br><br>";
    echo "The database could not be created or accessed. Please check your credentials and permissions.";
    echo "</div>";
    echo "<p><a href='test-connection.php'>← Run Connection Test</a></p>";
    exit;
  }
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

function columnExists($conn, $table, $column) {
  $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
  return $result && $result->num_rows > 0;
}

function tableExists($conn, $table) {
  $result = $conn->query("SHOW TABLES LIKE '$table'");
  return $result && $result->num_rows > 0;
}

function indexExists($conn, $table, $index) {
  $result = $conn->query("SHOW INDEX FROM `$table` WHERE Key_name = '$index'");
  return $result && $result->num_rows > 0;
}

$errors = [];
$success = [];

echo "<!DOCTYPE html><html><head><title>Database Migration</title>";
echo "<style>body{font-family:Arial,sans-serif;padding:20px;background:#f5f5f5;}";
echo ".container{max-width:900px;margin:0 auto;background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}";
echo "h1{color:#002740;}pre{background:#f5f5f5;padding:15px;border-radius:5px;overflow-x:auto;}</style>";
echo "</head><body><div class='container'>";
echo "<h1>Database Migration</h1>";
echo "<pre>";

// First, create base tables from schema.sql if they don't exist
$base_tables = ['categories', 'nominees', 'votes'];
$missing_tables = [];
foreach ($base_tables as $table) {
  if (!tableExists($conn, $table)) {
    $missing_tables[] = $table;
  }
}

if (!empty($missing_tables)) {
  echo "Creating base tables from schema.sql...\n";
  $schema_path = __DIR__ . '/schema.sql';
  if (file_exists($schema_path)) {
    $schema = file_get_contents($schema_path);
    if ($schema !== false) {
      // Split by semicolon and execute each statement
      $statements = array_filter(array_map('trim', explode(';', $schema)));
      foreach ($statements as $stmt) {
        if (!empty($stmt) && !preg_match('/^--/', $stmt)) {
          try {
            $conn->query($stmt);
            if (preg_match('/CREATE TABLE.*?(\w+)/i', $stmt, $matches)) {
              $table_name = $matches[1];
              if (in_array($table_name, $missing_tables)) {
                $success[] = "Created base table $table_name";
              }
            }
          } catch (Exception $e) {
            // Ignore errors for existing tables or duplicate inserts
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate entry') === false) {
              $errors[] = "Schema error: " . $e->getMessage();
            }
          }
        }
      }
    } else {
      $errors[] = "Could not read schema.sql file";
    }
  } else {
    $errors[] = "schema.sql file not found at $schema_path";
  }
  echo "\n";
}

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
echo "</div></body></html>";
?>

