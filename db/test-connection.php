<?php
/**
 * Database Connection Test Script
 * This will help diagnose database connection issues
 */

// Load configuration
$config_path = __DIR__ . '/../config.php';
if (file_exists($config_path)) {
  require_once $config_path;
  $DB_HOST = defined('DB_HOST') ? DB_HOST : 'localhost';
  $DB_USER = defined('DB_USER') ? DB_USER : 'root';
  $DB_PASS = defined('DB_PASS') ? DB_PASS : '';
  $DB_NAME = defined('DB_NAME') ? DB_NAME : 'atc_awards';
} else {
  die("Error: config.php not found!");
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
  <title>Database Connection Test</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #002740; }
    .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .success { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 15px 0; color: #2e7d32; }
    .error { background: #ffebee; padding: 15px; border-radius: 5px; margin: 15px 0; color: #c62828; }
    .warning { background: #fff3e0; padding: 15px; border-radius: 5px; margin: 15px 0; color: #e65100; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Database Connection Test</h1>
    
    <div class="info">
      <strong>Current Configuration:</strong><br>
      Host: <code><?php echo htmlspecialchars($DB_HOST); ?></code><br>
      User: <code><?php echo htmlspecialchars($DB_USER); ?></code><br>
      Database: <code><?php echo htmlspecialchars($DB_NAME); ?></code><br>
      Password: <code><?php echo str_repeat('*', strlen($DB_PASS)); ?></code>
    </div>

    <h2>Test 1: Connect to MySQL Server (without database)</h2>
    <?php
    // Try connecting with error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    try {
      $conn_raw = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
      if ($conn_raw->connect_error) {
        throw new Exception($conn_raw->connect_error);
      }
      echo '<div class="success">';
      echo '<strong>✓ Successfully connected to MySQL server!</strong><br>';
      echo 'MySQL Version: ' . $conn_raw->server_info . '<br>';
      echo 'Host Info: ' . $conn_raw->host_info;
      echo '</div>';
      
      // Test 2: Check if database exists
      echo '<h2>Test 2: Check Database</h2>';
      $db_check = $conn_raw->query("SHOW DATABASES LIKE '" . $conn_raw->real_escape_string($DB_NAME) . "'");
      if ($db_check && $db_check->num_rows > 0) {
        echo '<div class="success">';
        echo '<strong>✓ Database exists!</strong>';
        echo '</div>';
      } else {
        echo '<div class="warning">';
        echo '<strong>⚠ Database does not exist yet.</strong><br>';
        echo 'The migration script will attempt to create it.';
        echo '</div>';
      }
      
      // Test 3: Try to connect to the database
      echo '<h2>Test 3: Connect to Database</h2>';
      try {
        $conn_db = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
        echo '<div class="success">';
        echo '<strong>✓ Successfully connected to database!</strong><br>';
        
        // List tables
        $tables = $conn_db->query("SHOW TABLES");
        if ($tables && $tables->num_rows > 0) {
          echo '<br><strong>Existing tables:</strong><ul>';
          while ($row = $tables->fetch_array()) {
            echo '<li>' . htmlspecialchars($row[0]) . '</li>';
          }
          echo '</ul>';
        } else {
          echo '<br><strong>No tables found.</strong> The database is empty. You can now run the migration script.';
        }
        echo '</div>';
        $conn_db->close();
      } catch (Exception $e) {
        echo '<div class="error">';
        echo '<strong>✗ Cannot connect to database:</strong><br>';
        echo htmlspecialchars($e->getMessage());
        echo '</div>';
      }
      
      $conn_raw->close();
      
    } catch (Exception $e) {
      echo '<div class="error">';
      echo '<strong>✗ Connection Failed:</strong><br>';
      echo htmlspecialchars($e->getMessage());
      echo '</div>';
      
      // Try alternative hosts
      echo '<div class="warning">';
      echo '<strong>Trying alternative hosts...</strong><br>';
      $alt_hosts = ['127.0.0.1', 'localhost'];
      $found_working = false;
      foreach ($alt_hosts as $alt_host) {
        if ($alt_host === $DB_HOST) continue;
        try {
          $test_conn = new mysqli($alt_host, $DB_USER, $DB_PASS);
          echo "✓ <strong>Success with host:</strong> <code>$alt_host</code><br>";
          echo "Update <code>DB_HOST</code> in config.php to: <code>$alt_host</code><br>";
          $test_conn->close();
          $found_working = true;
          break;
        } catch (Exception $test_e) {
          echo "✗ Failed with host: <code>$alt_host</code> - " . htmlspecialchars($test_e->getMessage()) . "<br>";
        }
      }
      if (!$found_working) {
        echo "<br><strong>All connection attempts failed.</strong> Please verify your credentials with your hosting provider.";
      }
      echo '</div>';
    }
    ?>

    <h2>Recommendations</h2>
    <div class="info">
      <ul>
        <li>If connection failed, check with your hosting provider for the correct database host (it might not be 'localhost')</li>
        <li>Verify the database username and password in your hosting control panel (cPanel, Plesk, etc.)</li>
        <li>Ensure the database user has proper permissions (CREATE, ALTER, INSERT, UPDATE, DELETE, SELECT)</li>
        <li>If the database doesn't exist, the migration script will try to create it (if the user has CREATE DATABASE permission)</li>
      </ul>
    </div>

    <p><a href="migrate.php">← Back to Migration</a></p>
  </div>
</body>
</html>

