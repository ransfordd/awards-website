<?php
/**
 * Test MySQL Socket Connection
 * phpMyAdmin shows "Localhost via UNIX socket" - let's test socket connections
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
  <title>Test MySQL Socket Connection</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #002740; }
    .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .success { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 15px 0; color: #2e7d32; }
    .error { background: #ffebee; padding: 15px; border-radius: 5px; margin: 15px 0; color: #c62828; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
  </style>
</head>
<body>
  <div class="container">
    <h1>MySQL Socket Connection Test</h1>
    
    <div class="info">
      <strong>Current Configuration:</strong><br>
      User: <code><?php echo htmlspecialchars($DB_USER); ?></code><br>
      Database: <code><?php echo htmlspecialchars($DB_NAME); ?></code><br>
      Password: <code><?php echo str_repeat('*', strlen($DB_PASS)); ?></code>
    </div>

    <h2>Finding MySQL Socket Path</h2>
    <?php
    // Try to find MySQL socket path
    $socket_paths = [
      '/var/lib/mysql/mysql.sock',
      '/tmp/mysql.sock',
      '/var/run/mysqld/mysqld.sock',
      '/var/mysql/mysql.sock',
      ini_get('mysqli.default_socket'),
    ];
    
    // Also try to get from php.ini
    $ini_socket = ini_get('mysqli.default_socket');
    if ($ini_socket && !in_array($ini_socket, $socket_paths)) {
      $socket_paths[] = $ini_socket;
    }
    
    // Remove duplicates and empty values
    $socket_paths = array_unique(array_filter($socket_paths));
    
    echo "<p><strong>Checking for MySQL socket files:</strong></p><ul>";
    $found_sockets = [];
    foreach ($socket_paths as $socket) {
      if (file_exists($socket)) {
        echo "<li><code>$socket</code> - ✓ Found</li>";
        $found_sockets[] = $socket;
      } else {
        echo "<li><code>$socket</code> - ✗ Not found</li>";
      }
    }
    echo "</ul>";
    
    if (empty($found_sockets)) {
      echo "<div class='info'>";
      echo "<p>No socket files found in common locations. MySQLi will use the default socket when connecting to 'localhost'.</p>";
      echo "</div>";
    }
    
    // Get mysqli default socket
    $default_socket = ini_get('mysqli.default_socket');
    if ($default_socket) {
      echo "<p><strong>PHP mysqli.default_socket:</strong> <code>$default_socket</code></p>";
    }
    ?>
    
    <h2>Testing Connection Methods</h2>
    
    <?php
    // Set connection timeout
    ini_set('default_socket_timeout', 5);
    
    // Test 1: Standard localhost (should use socket automatically)
    echo "<h3>Test 1: Standard 'localhost' connection</h3>";
    flush();
    ob_flush();
    
    $conn1 = @new mysqli('localhost', $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn1->connect_error) {
      echo "<div class='error'>";
      echo "✗ Failed: " . htmlspecialchars($conn1->connect_error) . "<br>";
      echo "Error Code: " . $conn1->connect_errno;
      echo "</div>";
    } else {
      echo "<div class='success'>";
      echo "✓ Connected successfully!<br>";
      echo "Host Info: " . htmlspecialchars($conn1->host_info) . "<br>";
      echo "Server Info: " . htmlspecialchars($conn1->server_info) . "<br>";
      echo "Connection Method: " . (strpos($conn1->host_info, 'socket') !== false ? 'UNIX Socket' : 'TCP/IP');
      $conn1->close();
      echo "</div>";
    }
    flush();
    ob_flush();
    
    // Test 2: Try with explicit socket if we found one
    if (!empty($found_sockets)) {
      echo "<h3>Test 2: Connection with explicit socket</h3>";
      flush();
      ob_flush();
      
      $socket = $found_sockets[0];
      $conn2 = @new mysqli('localhost', $DB_USER, $DB_PASS, $DB_NAME, null, $socket);
      if ($conn2->connect_error) {
        echo "<div class='error'>";
        echo "✗ Failed with socket <code>$socket</code>: " . htmlspecialchars($conn2->connect_error) . "<br>";
        echo "Error Code: " . $conn2->connect_errno;
        echo "</div>";
      } else {
        echo "<div class='success'>";
        echo "✓ Connected successfully with socket <code>$socket</code>!<br>";
        echo "Host Info: " . htmlspecialchars($conn2->host_info) . "<br>";
        $conn2->close();
        echo "</div>";
      }
      flush();
      ob_flush();
    }
    
    // Test 3: Try 127.0.0.1 (forces TCP/IP, not socket)
    echo "<h3>Test 3: TCP/IP connection (127.0.0.1)</h3>";
    flush();
    ob_flush();
    
    $conn3 = @new mysqli('127.0.0.1', $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn3->connect_error) {
      echo "<div class='error'>";
      echo "✗ Failed: " . htmlspecialchars($conn3->connect_error) . "<br>";
      echo "Error Code: " . $conn3->connect_errno;
      echo "</div>";
    } else {
      echo "<div class='success'>";
      echo "✓ Connected successfully via TCP/IP!<br>";
      echo "Host Info: " . htmlspecialchars($conn3->host_info) . "<br>";
      $conn3->close();
      echo "</div>";
    }
    flush();
    ob_flush();
    
    // Test 4: Check user permissions
    echo "<h3>Test 4: Checking User Permissions</h3>";
    flush();
    ob_flush();
    
    $conn4 = @new mysqli('localhost', $DB_USER, $DB_PASS);
    if ($conn4->connect_error) {
      echo "<div class='error'>";
      echo "✗ Cannot connect to MySQL server to check permissions: " . htmlspecialchars($conn4->connect_error) . "<br>";
      echo "Error Code: " . $conn4->connect_errno;
      echo "</div>";
    } else {
      echo "<div class='success'>";
      echo "✓ Connected to MySQL server (without database)<br>";
      
      // Check if user can access the database
      $result = $conn4->query("SHOW DATABASES LIKE '" . $conn4->real_escape_string($DB_NAME) . "'");
      if ($result && $result->num_rows > 0) {
        echo "✓ Database '$DB_NAME' exists and is visible to user<br>";
        
        // Try to select the database
        if ($conn4->select_db($DB_NAME)) {
          echo "✓ User has permission to access database '$DB_NAME'<br>";
          
          // List tables
          $tables = $conn4->query("SHOW TABLES");
          if ($tables) {
            $table_count = $tables->num_rows;
            echo "✓ Database contains $table_count table(s)<br>";
          }
        } else {
          echo "<span style='color: #f57c00;'>⚠ User cannot select database '$DB_NAME': " . htmlspecialchars($conn4->error) . "</span><br>";
        }
      } else {
        echo "<span style='color: #f57c00;'>⚠ Database '$DB_NAME' not found or not visible to user</span><br>";
      }
      
      $conn4->close();
      echo "</div>";
    }
    flush();
    ob_flush();
    ?>
    
    <h2>Recommendations</h2>
    <div class="info">
      <p><strong>Based on phpMyAdmin showing "Localhost via UNIX socket":</strong></p>
      <ul>
        <li>Your server uses UNIX socket connections for MySQL</li>
        <li>Using <code>localhost</code> as the host should automatically use the socket</li>
        <li>If connection fails, it's likely a permissions issue, not a host issue</li>
      </ul>
      <p><strong>If all tests fail:</strong></p>
      <ol>
        <li>Verify the username and password in cPanel match exactly (case-sensitive)</li>
        <li>Check that the database user has been granted permissions to the database</li>
        <li>In cPanel, go to "MySQL Databases" → "Add User To Database" and ensure the user is added</li>
        <li>Try resetting the database user password in cPanel</li>
      </ol>
    </div>
    
    <p><a href="test-connection.php">← Back to Connection Test</a> | <a href="find-db-host.php">Find Database Host</a> | <a href="migrate.php">Try Migration</a></p>
  </div>
</body>
</html>

