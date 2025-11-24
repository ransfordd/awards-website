<?php
/**
 * Quick Database Connection Test
 * Simple test with timeout to prevent hanging
 */

header('Content-Type: text/html; charset=utf-8');
set_time_limit(10); // Maximum 10 seconds

// Load configuration
$config_path = __DIR__ . '/../config.php';
if (!file_exists($config_path)) {
  die("<h1>Error</h1><p>config.php not found!</p>");
}

require_once $config_path;

$DB_USER = defined('DB_USER') ? DB_USER : 'root';
$DB_PASS = defined('DB_PASS') ? DB_PASS : '';
$DB_NAME = defined('DB_NAME') ? DB_NAME : 'atc_awards';

?>
<!DOCTYPE html>
<html>
<head>
  <title>Quick DB Test</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
    h1 { color: #002740; }
    .success { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 15px 0; color: #2e7d32; }
    .error { background: #ffebee; padding: 15px; border-radius: 5px; margin: 15px 0; color: #c62828; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Quick Database Connection Test</h1>
    
    <p><strong>Testing:</strong> User: <code><?php echo htmlspecialchars($DB_USER); ?></code> | Database: <code><?php echo htmlspecialchars($DB_NAME); ?></code></p>
    
    <?php
    echo "<p>Attempting connection...</p>";
    flush();
    
    // Try connection with error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    try {
      $conn = new mysqli('localhost', $DB_USER, $DB_PASS, $DB_NAME);
      
      echo "<div class='success'>";
      echo "<h2>✓ SUCCESS!</h2>";
      echo "<p>Connected successfully to database!</p>";
      echo "<p><strong>Host Info:</strong> " . htmlspecialchars($conn->host_info) . "</p>";
      echo "<p><strong>Server Version:</strong> " . htmlspecialchars($conn->server_info) . "</p>";
      
      // Check tables
      $result = $conn->query("SHOW TABLES");
      if ($result) {
        $table_count = $result->num_rows;
        echo "<p><strong>Tables in database:</strong> $table_count</p>";
        if ($table_count > 0) {
          echo "<ul>";
          while ($row = $result->fetch_array()) {
            echo "<li>" . htmlspecialchars($row[0]) . "</li>";
          }
          echo "</ul>";
        }
      }
      
      $conn->close();
      echo "</div>";
      
    } catch (mysqli_sql_exception $e) {
      echo "<div class='error'>";
      echo "<h2>✗ CONNECTION FAILED</h2>";
      echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
      echo "<p><strong>Error Code:</strong> " . $e->getCode() . "</p>";
      echo "</div>";
      
      // Additional troubleshooting
      echo "<div style='background: #fff3e0; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
      echo "<h3>Troubleshooting Steps:</h3>";
      echo "<ol>";
      echo "<li>Verify username and password in cPanel → MySQL Databases</li>";
      echo "<li>Ensure user <code>$DB_USER</code> is added to database <code>$DB_NAME</code></li>";
      echo "<li>Check that user has ALL PRIVILEGES on the database</li>";
      echo "<li>Try resetting the database user password in cPanel</li>";
      echo "</ol>";
      echo "</div>";
    }
    ?>
    
    <p><a href="test-connection.php">← Back to Connection Test</a> | <a href="migrate.php">Try Migration</a></p>
  </div>
</body>
</html>

