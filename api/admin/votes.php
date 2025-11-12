<?php
require __DIR__ . '/auth-check.php';
require __DIR__ . '/../db.php';
$conn = get_db();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $status = isset($_GET['status']) ? $_GET['status'] : 'all';
  $category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
  $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
  $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 1000;
  $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
  
  $where = ["c.year = ?"];
  $params = [$year];
  $types = 'i';
  
  if ($status === 'verified') {
    $where[] = "v.verified = TRUE";
  } else if ($status === 'unverified') {
    $where[] = "v.verified = FALSE";
  }
  
  if ($category_id > 0) {
    $where[] = "v.category_id = ?";
    $params[] = $category_id;
    $types .= 'i';
  }
  
  $sql = "SELECT v.id, v.voter_email, v.verified, v.created_at, v.verified_at,
                 n.name as nominee_name, n.id as nominee_id,
                 c.name as category_name, c.id as category_id
          FROM votes v
          JOIN nominees n ON v.nominee_id = n.id
          JOIN categories c ON v.category_id = c.id
          WHERE " . implode(' AND ', $where) . "
          ORDER BY v.created_at DESC
          LIMIT ? OFFSET ?";
  
  $params[] = $limit;
  $params[] = $offset;
  $types .= 'ii';
  
  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $res = $stmt->get_result();
  
  $votes = [];
  while ($row = $res->fetch_assoc()) {
    $votes[] = [
      'id' => intval($row['id']),
      'nominee_name' => $row['nominee_name'],
      'nominee_id' => intval($row['nominee_id']),
      'category_name' => $row['category_name'],
      'category_id' => intval($row['category_id']),
      'voter_email' => $row['voter_email'],
      'verified' => (bool)$row['verified'],
      'created_at' => $row['created_at'],
      'verified_at' => $row['verified_at']
    ];
  }
  
  // Get total count for pagination
  $countSql = "SELECT COUNT(*) as total
               FROM votes v
               JOIN nominees n ON v.nominee_id = n.id
               JOIN categories c ON v.category_id = c.id
               WHERE " . implode(' AND ', $where);
  
  $countParams = array_slice($params, 0, -2); // Remove limit and offset
  $countTypes = substr($types, 0, -2); // Remove limit and offset types
  
  if (!empty($countParams)) {
    $countStmt = $conn->prepare($countSql);
    $countStmt->bind_param($countTypes, ...$countParams);
    $countStmt->execute();
    $countRes = $countStmt->get_result();
    $total = $countRes->fetch_assoc()['total'];
  } else {
    $total = $conn->query($countSql)->fetch_assoc()['total'];
  }
  
  json_out([
    'votes' => $votes,
    'total' => intval($total),
    'limit' => $limit,
    'offset' => $offset
  ]);
  
} else if ($method === 'POST') {
  // Manual verification of votes
  $input = json_decode(file_get_contents('php://input'), true);
  if (!$input) {
    $input = $_POST;
  }
  
  $action = isset($input['action']) ? $input['action'] : '';
  $vote_id = isset($input['vote_id']) ? intval($input['vote_id']) : 0;
  
  if ($action === 'verify' && $vote_id > 0) {
    // Verify the vote
    $stmt = $conn->prepare("UPDATE votes SET verified = TRUE, verified_at = NOW() WHERE id = ? AND verified = FALSE");
    $stmt->bind_param('i', $vote_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
      json_out(['ok' => true, 'message' => 'Vote verified successfully']);
    } else {
      http_response_code(400);
      json_out(['error' => 'Vote not found or already verified']);
    }
  } else if ($action === 'unverify' && $vote_id > 0) {
    // Unverify the vote (admin action)
    $stmt = $conn->prepare("UPDATE votes SET verified = FALSE, verified_at = NULL WHERE id = ?");
    $stmt->bind_param('i', $vote_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
      json_out(['ok' => true, 'message' => 'Vote unverified successfully']);
    } else {
      http_response_code(400);
      json_out(['error' => 'Vote not found']);
    }
  } else {
    http_response_code(400);
    json_out(['error' => 'Invalid action or vote ID']);
  }
  
} else {
  http_response_code(405);
  json_out(['error' => 'Method not allowed']);
}
?>

