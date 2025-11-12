<?php
require __DIR__ . '/db.php';
$conn = get_db();
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { $input = $_POST; }

$category_id = isset($input['category_id']) ? intval($input['category_id']) : 0;
$nominee_id = isset($input['nominee_id']) ? intval($input['nominee_id']) : 0;
$nominee_name = isset($input['nominee_name']) ? trim($input['nominee_name']) : '';
$voter_name = isset($input['voter_name']) ? trim($input['voter_name']) : null;
$voter_email = isset($input['voter_email']) ? trim($input['voter_email']) : null;
$voter_ip = $_SERVER['REMOTE_ADDR'] ?? '';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Validate email is required
if (empty($voter_email) || !filter_var($voter_email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  json_out(['error' => 'Valid email address is required']);
  exit;
}

if ($category_id <= 0) {
  http_response_code(400);
  json_out(['error' => 'Invalid category']);
  exit;
}

// Check if category is open for voting
$catCheck = $conn->prepare("SELECT status, voting_start, voting_end FROM categories WHERE id = ?");
$catCheck->bind_param('i', $category_id);
$catCheck->execute();
$catRes = $catCheck->get_result();
if ($catRes->num_rows === 0) {
  http_response_code(404);
  json_out(['error' => 'Category not found']);
  exit;
}
$category = $catRes->fetch_assoc();

if ($category['status'] !== 'open') {
  http_response_code(403);
  json_out(['error' => 'Voting is not open for this category']);
  exit;
}

// Check voting period
$now = date('Y-m-d H:i:s');
if ($category['voting_start'] && $now < $category['voting_start']) {
  http_response_code(403);
  json_out(['error' => 'Voting has not started yet']);
  exit;
}
if ($category['voting_end'] && $now > $category['voting_end']) {
  http_response_code(403);
  json_out(['error' => 'Voting has ended']);
  exit;
}

// If nominee_name is provided and nominee_id is not, upsert nominee
if ($nominee_id <= 0 && $nominee_name !== '') {
  $stmt = $conn->prepare('INSERT INTO nominees (category_id, name, status) VALUES (?, ?, "approved")');
  $stmt->bind_param('is', $category_id, $nominee_name);
  if (!$stmt->execute()) {
    // Try to find if exists
    $find = $conn->prepare('SELECT id FROM nominees WHERE category_id=? AND name=? LIMIT 1');
    $find->bind_param('is', $category_id, $nominee_name);
    $find->execute();
    $res = $find->get_result();
    if ($row = $res->fetch_assoc()) {
      $nominee_id = intval($row['id']);
    }
  } else {
    $nominee_id = $stmt->insert_id;
  }
}

if ($nominee_id <= 0) {
  http_response_code(400);
  json_out(['error' => 'Invalid nominee']);
  exit;
}

// Check if already voted (verified vote) in last 24 hours
$limit = $conn->prepare('SELECT COUNT(*) c FROM votes WHERE category_id=? AND voter_email=? AND verified=TRUE AND created_at > (NOW() - INTERVAL 1 DAY)');
  $limit->bind_param('is', $category_id, $voter_email);
  $limit->execute();
  $res = $limit->get_result();
  $row = $res->fetch_assoc();
if (intval($row['c']) > 0) {
  http_response_code(429);
  json_out(['error' => 'You have already voted for this category in the last 24 hours.']);
  exit;
}

// Generate verification token
$token = bin2hex(random_bytes(32));

// Insert vote (unverified)
$stmt = $conn->prepare('INSERT INTO votes (category_id, nominee_id, voter_name, voter_email, voter_ip, user_agent, verification_token) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('iisssss', $category_id, $nominee_id, $voter_name, $voter_email, $voter_ip, $user_agent, $token);
if (!$stmt->execute()) {
  http_response_code(500);
  json_out(['error' => 'Failed to submit vote']);
  exit;
}

$vote_id = $stmt->insert_id;

// Send verification email
// Use BASE_URL from config if available, otherwise auto-detect
$base_url = defined('BASE_URL') && BASE_URL !== 'http://your-domain.com' 
  ? BASE_URL 
  : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']);
$verify_url = rtrim($base_url, '/') . '/verify.html?token=' . $token;

$from_email = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== 'noreply@your-domain.com'
  ? SMTP_FROM_EMAIL
  : 'noreply@' . $_SERVER['HTTP_HOST'];
$from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ATC Awards';

$subject = "Verify Your Vote - ATC Awards";
$message = "Thank you for voting!\n\n";
$message .= "Please click the link below to verify your email and confirm your vote:\n\n";
$message .= $verify_url . "\n\n";
$message .= "This link will expire in 24 hours.\n\n";
$message .= "If you did not vote, please ignore this email.\n";

$headers = "From: {$from_name} <{$from_email}>\r\n";
$headers .= "Reply-To: {$from_email}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// Try to send email
$mail_sent = @mail($voter_email, $subject, $message, $headers);

// Check if we're in development mode (localhost)
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1']) || 
                strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
                strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0;

// In development, always return the verification link even if mail() fails
if ($is_localhost || !$mail_sent) {
  json_out([
    'ok' => true,
    'vote_id' => $vote_id,
    'message' => $is_localhost 
      ? 'Vote submitted! Since you\'re on localhost, use the verification link below to verify your vote.'
      : 'Vote submitted! Email may not have been sent. Use the verification link below to verify your vote.',
    'verification_sent' => $mail_sent,
    'verification_link' => $verify_url,
    'development_mode' => $is_localhost
  ]);
} else {
  json_out([
    'ok' => true,
    'vote_id' => $vote_id,
    'message' => 'Vote submitted! Please check your email to verify your vote.',
    'verification_sent' => true
  ]);
}
