<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

// Ensure mysqli does not throw exceptions that would stop initialization
if (function_exists('mysqli_report')) { @mysqli_report(MYSQLI_REPORT_OFF); }

// Load configuration file
$config_path = __DIR__ . '/../config.php';
if (file_exists($config_path)) {
  require_once $config_path;
  // Use config file values
  $DB_HOST = defined('DB_HOST') ? DB_HOST : 'localhost';
  $DB_USER = defined('DB_USER') ? DB_USER : 'root';
  $DB_PASS = defined('DB_PASS') ? DB_PASS : '';
  $DB_NAME = defined('DB_NAME') ? DB_NAME : 'atc_awards';
} else {
  // Fallback to environment variables or defaults (for local development)
  $DB_HOST = getenv('ATC_DB_HOST') ?: '127.0.0.1';
  $DB_USER = getenv('ATC_DB_USER') ?: 'root';
  $DB_PASS = getenv('ATC_DB_PASS') ?: '';
  $DB_NAME = getenv('ATC_DB_NAME') ?: 'atc_awards';
}

function db_connect_raw($host, $user, $pass) {
  $conn = new mysqli($host, $user, $pass);
  if ($conn->connect_error) { http_response_code(500); die(json_encode(['error' => 'DB connect failed', 'detail' => $conn->connect_error])); }
  return $conn;
}

function db_connect_db($host, $user, $pass, $name) {
  $conn = @new mysqli($host, $user, $pass, $name);
  if ($conn->connect_error) { return null; }
  return $conn;
}

function init_db_if_needed($host, $user, $pass, $name) {
  $conn = db_connect_db($host, $user, $pass, $name);
  if ($conn) { return $conn; }

  // Try to create database (may fail if user doesn't have CREATE DATABASE permission)
  $root = db_connect_raw($host, $user, $pass);
  if ($root) {
    // Use backticks for database name in case it contains special characters (like hyphens)
    $root->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $root->close();
  }

  $conn = db_connect_db($host, $user, $pass, $name);
  if (!$conn) { 
    http_response_code(500); 
    die(json_encode(['error' => 'Unable to open database', 'detail' => 'Please ensure the database exists and credentials are correct'])); 
  }

  $schema = file_get_contents(__DIR__ . '/../db/schema.sql');
  if ($schema !== false) {
    foreach (explode(";\n", $schema) as $stmt) {
      $trim = trim($stmt);
      if ($trim !== '') { 
        // Use backticks for database/table names
        $stmt = str_replace('`', '', $stmt); // Remove existing backticks to avoid double
        $conn->query($stmt); 
      }
    }
  }
  return $conn;
}

function get_db() {
  global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
  static $conn = null;
  if ($conn === null) { $conn = init_db_if_needed($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME); }
  return $conn;
}

function json_out($data) { echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
?>
