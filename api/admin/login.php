<?php
require __DIR__ . '/../db.php';
session_start();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input) { $input = $_POST; }
  
  $username = isset($input['username']) ? trim($input['username']) : '';
  $password = isset($input['password']) ? trim($input['password']) : '';
  
  if (empty($username) || empty($password)) {
    http_response_code(400);
    json_out(['error' => 'Username and password are required']);
    exit;
  }
  
  $conn = get_db();
  $stmt = $conn->prepare("SELECT id, username, password_hash FROM admin_credentials WHERE username = ? LIMIT 1");
  $stmt->bind_param('s', $username);
  $stmt->execute();
  $res = $stmt->get_result();
  
  if ($res->num_rows === 0) {
    http_response_code(401);
    json_out(['error' => 'Invalid credentials']);
    exit;
  }
  
  $admin = $res->fetch_assoc();
  
  if (!password_verify($password, $admin['password_hash'])) {
    http_response_code(401);
    json_out(['error' => 'Invalid credentials']);
    exit;
  }
  
  // Update last login
  $update = $conn->prepare("UPDATE admin_credentials SET last_login = NOW() WHERE id = ?");
  $update->bind_param('i', $admin['id']);
  $update->execute();
  
  // Set session
  $_SESSION['admin_id'] = $admin['id'];
  $_SESSION['admin_username'] = $admin['username'];
  $_SESSION['admin_logged_in'] = true;
  
  json_out(['ok' => true, 'message' => 'Login successful']);
  
} else if ($method === 'GET') {
  // Check if logged in
  if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    json_out(['logged_in' => true, 'username' => $_SESSION['admin_username']]);
  } else {
    json_out(['logged_in' => false]);
  }
  
} else if ($method === 'DELETE' || (isset($_GET['logout']) && $_GET['logout'] === '1')) {
  // Logout
  session_destroy();
  json_out(['ok' => true, 'message' => 'Logged out']);
  
} else {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
}
?>

