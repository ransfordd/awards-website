<?php
require __DIR__ . '/db.php';
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
  exit;
}

$token = isset($_GET['token']) ? trim($_GET['token']) : 
         (isset($_POST['token']) ? trim($_POST['token']) : '');

if (empty($token)) {
  http_response_code(400);
  json_out(['error' => 'Verification token required']);
  exit;
}

// Find vote by token
$stmt = $conn->prepare("SELECT id, verified, created_at FROM votes WHERE verification_token = ? LIMIT 1");
$stmt->bind_param('s', $token);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
  http_response_code(404);
  json_out(['error' => 'Invalid verification token']);
  exit;
}

$vote = $res->fetch_assoc();

if ($vote['verified']) {
  json_out(['ok' => true, 'message' => 'Email already verified']);
  exit;
}

// Check if token expired (24 hours)
$created = strtotime($vote['created_at']);
if (time() - $created > 86400) {
  http_response_code(410);
  json_out(['error' => 'Verification token expired. Please vote again.']);
  exit;
}

// Verify the vote
$update = $conn->prepare("UPDATE votes SET verified = TRUE, verified_at = NOW() WHERE id = ?");
$update->bind_param('i', $vote['id']);
$update->execute();

json_out(['ok' => true, 'message' => 'Email verified successfully. Your vote has been counted!']);
?>

