<?php
/**
 * Check Database Credentials
 * Helps verify the exact username format and test different variations
 */

header('Content-Type: text/html; charset=utf-8');
set_time_limit(10);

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
  <title>Check Database Credentials</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
    h1 { color: #002740; }
    .info { background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .success { background: #e8f5e9; padding: 15px; border-radius: 5px; margin: 15px 0; color: #2e7d32; }
    .error { background: #ffebee; padding: 15px; border-radius: 5px; margin: 15px 0; color: #c62828; }
    .warning { background: #fff3e0; padding: 15px; border-radius: 5px; margin: 15px 0; color: #e65100; }
    code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
    pre { background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; }
    .test-item { margin: 10px 0; padding: 10px; border-left: 3px solid #ddd; }
    .test-item.success { border-left-color: #4caf50; background: #f1f8e9; }
    .test-item.failed { border-left-color: #f44336; background: #ffebee; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Database Credentials Checker</h1>
    
    <div class="info">
      <strong>Current Configuration in config.php:</strong><br>
      User: <code><?php echo htmlspecialchars($DB_USER); ?></code><br>
      Database: <code><?php echo htmlspecialchars($DB_NAME); ?></code><br>
      Password: <code><?php echo str_repeat('*', strlen($DB_PASS)); ?></code> (length: <?php echo strlen($DB_PASS); ?> characters)
    </div>

    <div class="warning">
      <h3>⚠ Important: Error 1045 = Access Denied</h3>
      <p>This means the username or password is incorrect, OR the user doesn't have permission to connect from PHP.</p>
      <p><strong>Since phpMyAdmin works, the credentials are likely correct, but there might be a permission issue.</strong></p>
    </div>

    <h2>What to Check in cPanel:</h2>
    <div class="info">
      <ol>
        <li><strong>Go to cPanel → MySQL Databases</strong></li>
        <li><strong>Find your database user</strong> - Look for the exact username format shown there</li>
        <li><strong>Verify the password:</strong>
          <ul>
            <li>Click "Change Password" next to the user</li>
            <li>Set a new password (copy it exactly)</li>
            <li>Update your <code>config.php</code> with the new password</li>
          </ul>
        </li>
        <li><strong>Check user permissions:</strong>
          <ul>
            <li>Make sure the user is added to the database</li>
            <li>Verify the user has "ALL PRIVILEGES" or at least: SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER</li>
          </ul>
        </li>
        <li><strong>Check username format:</strong>
          <ul>
            <li>In cPanel, the username might be shown as: <code>oceancybersite_atcawards</code></li>
            <li>Or it might need the full format: <code>oceancybersite_atcawards@localhost</code></li>
            <li>Copy the EXACT username as shown in cPanel</li>
          </ul>
        </li>
      </ol>
    </div>

    <h2>Testing Current Credentials</h2>
    <?php
    echo "<div class='test-item'>";
    echo "<strong>Testing: <code>$DB_USER</code> with database <code>$DB_NAME</code></strong><br>";
    
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    try {
      $conn = @new mysqli('localhost', $DB_USER, $DB_PASS, $DB_NAME);
      
      echo "<span style='color: #2e7d32;'>✓ SUCCESS! Connection works!</span><br>";
      echo "Host Info: " . htmlspecialchars($conn->host_info) . "<br>";
      $conn->close();
      echo "</div>";
      
    } catch (mysqli_sql_exception $e) {
      $error_code = $e->getCode();
      $error_msg = $e->getMessage();
      
      echo "<span style='color: #c62828;'>✗ FAILED</span><br>";
      echo "Error Code: $error_code<br>";
      echo "Error: " . htmlspecialchars($error_msg) . "<br>";
      echo "</div>";
      
      if ($error_code == 1045) {
        echo "<div class='error'>";
        echo "<h3>Error 1045: Access Denied</h3>";
        echo "<p><strong>This means:</strong></p>";
        echo "<ul>";
        echo "<li>The username is incorrect, OR</li>";
        echo "<li>The password is incorrect, OR</li>";
        echo "<li>The user doesn't have permission to connect from this host</li>";
        echo "</ul>";
        echo "<p><strong>Action Required:</strong></p>";
        echo "<ol>";
        echo "<li>Go to cPanel → MySQL Databases</li>";
        echo "<li>Find the user <code>$DB_USER</code></li>";
        echo "<li>Click 'Change Password' and set a new password</li>";
        echo "<li>Copy the new password exactly (including any special characters)</li>";
        echo "<li>Update <code>config.php</code> with the new password</li>";
        echo "<li>Make sure the user is added to database <code>$DB_NAME</code></li>";
        echo "</ol>";
        echo "</div>";
      }
    }
    ?>

    <h2>Common Issues & Solutions</h2>
    <div class="info">
      <h3>Issue 1: Password Contains Special Characters</h3>
      <p>If your password contains special characters like <code>%</code>, <code>!</code>, <code>@</code>, etc., make sure they're entered exactly in <code>config.php</code>.</p>
      <p><strong>Solution:</strong> Reset the password in cPanel to something simpler (letters and numbers only) to test, then update <code>config.php</code>.</p>
      
      <h3>Issue 2: Username Format</h3>
      <p>Some hosts require the full username format. Check cPanel for the exact format.</p>
      <p><strong>Solution:</strong> Copy the exact username from cPanel → MySQL Databases.</p>
      
      <h3>Issue 3: User Not Added to Database</h3>
      <p>The user exists but isn't assigned to the database.</p>
      <p><strong>Solution:</strong> In cPanel → MySQL Databases, use "Add User To Database" to assign the user.</p>
    </div>

    <h2>Next Steps</h2>
    <div class="warning">
      <p><strong>Please do the following:</strong></p>
      <ol>
        <li>Go to cPanel → MySQL Databases</li>
        <li>Find user <code><?php echo htmlspecialchars($DB_USER); ?></code></li>
        <li>Click "Change Password" and set a new password</li>
        <li>Copy the new password</li>
        <li>Update <code>config.php</code> on your server with the new password</li>
        <li>Refresh this page to test again</li>
      </ol>
    </div>

    <p><a href="test-connection.php">← Back to Connection Test</a> | <a href="quick-test.php">Quick Test</a></p>
  </div>
</body>
</html>

