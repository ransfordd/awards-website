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
$nominee_name = isset($input['nominee_name']) ? trim($input['nominee_name']) : '';
$company_name = isset($input['company_name']) ? trim($input['company_name']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$phone = isset($input['phone']) ? trim($input['phone']) : '';
$website = isset($input['website']) ? trim($input['website']) : '';
$bio = isset($input['bio']) ? trim($input['bio']) : '';
$country = isset($input['country']) ? trim($input['country']) : '';
$image_url = isset($input['image_url']) ? trim($input['image_url']) : '';

// Validation
if ($category_id <= 0) {
  http_response_code(400);
  json_out(['error' => 'Please select a category']);
  exit;
}

if (empty($nominee_name)) {
  http_response_code(400);
  json_out(['error' => 'Nominee name is required']);
  exit;
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  json_out(['error' => 'Valid email address is required']);
  exit;
}

// Check if category exists
$catCheck = $conn->prepare("SELECT id, name FROM categories WHERE id = ?");
$catCheck->bind_param('i', $category_id);
$catCheck->execute();
$catRes = $catCheck->get_result();
if ($catRes->num_rows === 0) {
  http_response_code(404);
  json_out(['error' => 'Category not found']);
  exit;
}
$category = $catRes->fetch_assoc();

// Insert nomination
$stmt = $conn->prepare('INSERT INTO nominations (category_id, nominee_name, company_name, email, phone, website, bio, country, image_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")');
$stmt->bind_param('issssssss', $category_id, $nominee_name, $company_name, $email, $phone, $website, $bio, $country, $image_url);

if (!$stmt->execute()) {
  http_response_code(500);
  json_out(['error' => 'Failed to submit nomination']);
  exit;
}

$nomination_id = $stmt->insert_id;

// Send confirmation email
$from_email = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== 'noreply@your-domain.com'
  ? SMTP_FROM_EMAIL
  : 'noreply@' . $_SERVER['HTTP_HOST'];
$from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ATC Awards';

$subject = "Nomination Received - ATC Awards";
$message = "Thank you for nominating!\n\n";
$message .= "Your nomination for \"$nominee_name\" in the category \"{$category['name']}\" has been received.\n\n";
$message .= "Our team will review your nomination and you will be notified once a decision has been made.\n\n";
$message .= "Nomination ID: #$nomination_id\n\n";
$message .= "Best regards,\nATC Awards Team";

$headers = "From: {$from_name} <{$from_email}>\r\n";
$headers .= "Reply-To: {$from_email}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

@mail($email, $subject, $message, $headers);

json_out([
  'ok' => true,
  'nomination_id' => $nomination_id,
  'message' => 'Nomination submitted successfully! You will receive a confirmation email shortly.'
]);
?>

