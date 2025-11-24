<?php
/**
 * Database Host Finder
 * This script helps identify the correct database host for your server
 */

header('Content-Type: text/html; charset=utf-8');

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
  <title>Find Database Host</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #002740; }
    .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .success { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 15px 0; color: #2e7d32; }
    .error { background: #ffebee; padding: 15px; border-radius: 5px; margin: 15px 0; color: #c62828; }
    .warning { background: #fff3e0; padding: 15px; border-radius: 5px; margin: 15px 0; color: #e65100; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
    .host-test { margin: 10px 0; padding: 10px; border-left: 3px solid #ddd; }
    .host-test.success { border-left-color: #4caf50; background: #f1f8e9; }
    .host-test.failed { border-left-color: #f44336; background: #ffebee; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Database Host Finder</h1>
    
    <div class="info">
      <strong>Current Configuration:</strong><br>
      User: <code><?php echo htmlspecialchars($DB_USER); ?></code><br>
      Database: <code><?php echo htmlspecialchars($DB_NAME); ?></code><br>
      Password: <code><?php echo str_repeat('*', strlen($DB_PASS)); ?></code>
    </div>

    <h2>Testing Common Database Hosts</h2>
    <p>On shared hosting, the database host is often different from 'localhost'. Let's test common options:</p>
    
    <?php
    // Common database hosts to try
    $hosts_to_try = [
      'localhost',
      '127.0.0.1',
      'localhost:3306',
      '127.0.0.1:3306',
      // Try to get server hostname
      gethostname(),
      $_SERVER['SERVER_NAME'] ?? '',
      // Common cPanel patterns
      'mysql.' . ($_SERVER['SERVER_NAME'] ?? 'localhost'),
      'db.' . ($_SERVER['SERVER_NAME'] ?? 'localhost'),
    ];
    
    // Remove duplicates and empty values
    $hosts_to_try = array_unique(array_filter($hosts_to_try));
    
    $working_hosts = [];
    
    foreach ($hosts_to_try as $host) {
      if (empty($host)) continue;
      
      echo "<div class='host-test'>";
      echo "<strong>Testing: <code>$host</code></strong><br>";
      
      // Try connecting without database first
      $conn = @new mysqli($host, $DB_USER, $DB_PASS);
      
      if ($conn->connect_error) {
        echo "<span style='color: #c62828;'>✗ Failed: " . htmlspecialchars($conn->connect_error) . "</span>";
        echo "</div>";
        continue;
      }
      
      // Connection successful!
      echo "<span style='color: #2e7d32;'>✓ Connected successfully!</span><br>";
      echo "MySQL Version: " . $conn->server_info . "<br>";
      echo "Host Info: " . $conn->host_info . "<br>";
      
      // Try to select the database
      $db_selected = @$conn->select_db($DB_NAME);
      if ($db_selected) {
        echo "<span style='color: #2e7d32;'>✓ Database '$DB_NAME' accessible!</span><br>";
        $working_hosts[] = ['host' => $host, 'db_accessible' => true];
      } else {
        echo "<span style='color: #f57c00;'>⚠ Database '$DB_NAME' not accessible (but server connection works)</span><br>";
        $working_hosts[] = ['host' => $host, 'db_accessible' => false];
      }
      
      $conn->close();
      echo "</div>";
    }
    
    if (!empty($working_hosts)) {
      echo "<div class='success'>";
      echo "<h3>✓ Working Hosts Found!</h3>";
      echo "<p>Update your <code>config.php</code> file with one of these hosts:</p>";
      echo "<pre>";
      foreach ($working_hosts as $wh) {
        if ($wh['db_accessible']) {
          echo "define('DB_HOST', '" . htmlspecialchars($wh['host']) . "'); // ✓ Recommended - Database accessible\n";
        } else {
          echo "define('DB_HOST', '" . htmlspecialchars($wh['host']) . "'); // ⚠ Server works but database not accessible\n";
        }
      }
      echo "</pre>";
      echo "</div>";
    } else {
      echo "<div class='error'>";
      echo "<h3>✗ No Working Hosts Found</h3>";
      echo "<p><strong>Possible issues:</strong></p>";
      echo "<ul>";
      echo "<li>The database username or password might be incorrect</li>";
      echo "<li>The database user might not have permission to connect from PHP</li>";
      echo "<li>Your hosting provider might use a non-standard database host</li>";
      echo "</ul>";
      echo "<p><strong>Next steps:</strong></p>";
      echo "<ol>";
      echo "<li>Check your hosting control panel (cPanel/Plesk) for the correct database host</li>";
      echo "<li>Verify the database username and password are correct</li>";
      echo "<li>Ensure the database user has 'ALL PRIVILEGES' or at least SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER permissions</li>";
      echo "<li>Contact your hosting provider support for the correct database hostname</li>";
      echo "</ol>";
      echo "</div>";
    }
    ?>
    
    <h2>Additional Information</h2>
    <div class="info">
      <strong>Server Information:</strong><br>
      Server Name: <code><?php echo htmlspecialchars($_SERVER['SERVER_NAME'] ?? 'Unknown'); ?></code><br>
      Server Hostname: <code><?php echo htmlspecialchars(gethostname()); ?></code><br>
      PHP Version: <code><?php echo PHP_VERSION; ?></code><br>
      MySQLi Extension: <code><?php echo extension_loaded('mysqli') ? 'Loaded' : 'Not Loaded'; ?></code>
    </div>
    
    <p><a href="test-connection.php">← Back to Connection Test</a> | <a href="migrate.php">Try Migration</a></p>
  </div>
</body>
</html>

