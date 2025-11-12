<?php
require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
  $input = $_POST;
}

$name = isset($input['name']) ? trim($input['name']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$subject = isset($input['subject']) ? trim($input['subject']) : '';
$message = isset($input['message']) ? trim($input['message']) : '';
$contact_type = isset($input['contact_type']) ? trim($input['contact_type']) : 'general';

// Validation
if (empty($name) || empty($email) || empty($message)) {
  http_response_code(400);
  json_out(['error' => 'Name, email, and message are required']);
  exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  json_out(['error' => 'Invalid email address']);
  exit;
}

// Email configuration
$to = defined('ADMIN_EMAIL') && ADMIN_EMAIL !== 'admin@your-domain.com'
  ? ADMIN_EMAIL
  : 'info@example.com'; // Fallback if not configured
$email_subject = $subject ?: "Contact Form: {$contact_type}";
$email_body = "Name: {$name}\n";
$email_body .= "Email: {$email}\n";
$email_body .= "Contact Type: {$contact_type}\n";
$email_body .= "Subject: {$subject}\n\n";
$email_body .= "Message:\n{$message}\n";

$from_email = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== 'noreply@your-domain.com'
  ? SMTP_FROM_EMAIL
  : 'noreply@' . $_SERVER['HTTP_HOST'];
$from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ATC Awards';

$headers = "From: {$from_name} <{$from_email}>\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// Send email
$mail_sent = @mail($to, $email_subject, $email_body, $headers);

if ($mail_sent) {
  json_out([
    'success' => true,
    'message' => 'Thank you for your message! We will get back to you soon.'
  ]);
} else {
  http_response_code(500);
  json_out([
    'error' => 'Failed to send message. Please try again or contact us directly.'
  ]);
}
?>

