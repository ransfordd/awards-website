<?php
require __DIR__ . '/auth-check.php';
require __DIR__ . '/../db.php';
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $status = isset($_GET['status']) ? $_GET['status'] : 'all';
  
  // Check if nominations table exists
  $tableCheck = $conn->query("SHOW TABLES LIKE 'nominations'");
  if ($tableCheck->num_rows === 0) {
    json_out(['nominations' => [], 'error' => 'Nominations table does not exist. Please run the database migration.']);
    exit;
  }
  
  $where = [];
  $params = [];
  $types = '';
  
  if ($status !== 'all') {
    $where[] = "n.status = ?";
    $params[] = $status;
    $types .= 's';
  }
  
  $sql = "SELECT n.*, c.name as category_name 
          FROM nominations n
          JOIN categories c ON n.category_id = c.id";
  
  if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
  }
  
  $sql .= " ORDER BY n.submitted_at DESC";
  
  try {
    if (!empty($params)) {
      $stmt = $conn->prepare($sql);
      if (!$stmt) {
        throw new Exception("SQL prepare error: " . $conn->error);
      }
      $stmt->bind_param($types, ...$params);
      $stmt->execute();
      $res = $stmt->get_result();
    } else {
      $res = $conn->query($sql);
      if (!$res) {
        throw new Exception("SQL query error: " . $conn->error);
      }
    }
    
    $nominations = [];
    while ($row = $res->fetch_assoc()) {
      $nominations[] = $row;
    }
    
    json_out(['nominations' => $nominations]);
  } catch (Exception $e) {
    http_response_code(500);
    json_out(['error' => 'Database error: ' . $e->getMessage(), 'nominations' => []]);
  }
  
} else if ($method === 'POST') {
  $input = json_decode(file_get_contents('php://input'), true);
  $action = isset($input['action']) ? $input['action'] : '';
  $id = isset($input['id']) ? intval($input['id']) : 0;
  
  if ($id <= 0) {
    http_response_code(400);
    json_out(['error' => 'Invalid nomination ID']);
    exit;
  }
  
  if ($action === 'approve') {
    // Get nomination details
    $stmt = $conn->prepare("SELECT * FROM nominations WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $nomination = $res->fetch_assoc();
    
    if (!$nomination) {
      http_response_code(404);
      json_out(['error' => 'Nomination not found']);
      exit;
    }
    
    // Create nominee
    $insert = $conn->prepare("INSERT INTO nominees (category_id, name, company_name, bio, website, country, image_url, contact_email, status, submitted_by_email, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'approved', ?, NOW())");
    $insert->bind_param('issssssss', 
      $nomination['category_id'],
      $nomination['nominee_name'],
      $nomination['company_name'],
      $nomination['bio'],
      $nomination['website'],
      $nomination['country'],
      $nomination['image_url'],
      $nomination['email'],
      $nomination['email']
    );
    
    if (!$insert->execute()) {
      http_response_code(500);
      json_out(['error' => 'Failed to create nominee']);
      exit;
    }
    
    // Update nomination status
    $update = $conn->prepare("UPDATE nominations SET status = 'approved', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?");
    $reviewed_by = $_SESSION['admin_username'];
    $update->bind_param('si', $reviewed_by, $id);
    $update->execute();
    
    // Send approval email
    $from_email = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== 'noreply@your-domain.com'
      ? SMTP_FROM_EMAIL
      : 'noreply@' . $_SERVER['HTTP_HOST'];
    $from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ATC Awards';
    
    $subject = "Nomination Approved - ATC Awards";
    $message = "Congratulations!\n\n";
    $message .= "Your nomination for \"{$nomination['nominee_name']}\" has been approved and added to the voting platform.\n\n";
    $message .= "Thank you for your submission!\n\n";
    $message .= "Best regards,\nATC Awards Team";
    
    $headers = "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    @mail($nomination['email'], $subject, $message, $headers);
    
    json_out(['ok' => true, 'message' => 'Nomination approved']);
    
  } else if ($action === 'reject') {
    $notes = isset($input['notes']) ? trim($input['notes']) : '';
    
    $update = $conn->prepare("UPDATE nominations SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ?, admin_notes = ? WHERE id = ?");
    $reviewed_by = $_SESSION['admin_username'];
    $update->bind_param('ssi', $reviewed_by, $notes, $id);
    $update->execute();
    
    // Send rejection email
    $stmt = $conn->prepare("SELECT * FROM nominations WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $nomination = $res->fetch_assoc();
    
    $from_email = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL !== 'noreply@your-domain.com'
      ? SMTP_FROM_EMAIL
      : 'noreply@' . $_SERVER['HTTP_HOST'];
    $from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'ATC Awards';
    
    $subject = "Nomination Status Update - ATC Awards";
    $message = "Thank you for your nomination.\n\n";
    $message .= "Unfortunately, your nomination for \"{$nomination['nominee_name']}\" could not be approved at this time.\n\n";
    if ($notes) {
      $message .= "Notes: $notes\n\n";
    }
    $message .= "Best regards,\nATC Awards Team";
    
    $headers = "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    @mail($nomination['email'], $subject, $message, $headers);
    
    json_out(['ok' => true, 'message' => 'Nomination rejected']);
    
  } else {
    http_response_code(400);
    json_out(['error' => 'Invalid action']);
  }
  
} else {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
}
?>

