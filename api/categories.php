<?php
require __DIR__ . '/db.php';
$conn = get_db();

$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$status = isset($_GET['status']) ? $_GET['status'] : null;

$where = ["c.year = ?"];
$params = [$year];
$types = 'i';

if ($status && in_array($status, ['draft', 'open', 'closed', 'completed'])) {
  $where[] = "c.status = ?";
  $params[] = $status;
  $types .= 's';
}

$sql = "SELECT c.id, c.name, c.description, c.image_url, c.year, 
               c.voting_start, c.voting_end, c.results_announced, c.status,
               COUNT(DISTINCT n.id) as nominee_count,
               COUNT(DISTINCT v.id) as vote_count,
               COUNT(DISTINCT CASE WHEN v.verified = TRUE THEN v.id END) as verified_vote_count
        FROM categories c
        LEFT JOIN nominees n ON c.id = n.category_id AND n.status = 'approved'
        LEFT JOIN votes v ON c.id = v.category_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY c.id, c.name, c.description, c.image_url, c.year, 
                 c.voting_start, c.voting_end, c.results_announced, c.status
        ORDER BY c.name";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($row = $res->fetch_assoc()) {
  // Determine voting status
  $now = date('Y-m-d H:i:s');
  $votingStatus = 'closed';
  if ($row['status'] === 'open' && $row['voting_start'] && $row['voting_end']) {
    if ($now < $row['voting_start']) {
      $votingStatus = 'upcoming';
    } else if ($now >= $row['voting_start'] && $now <= $row['voting_end']) {
      $votingStatus = 'open';
    }
  } else if ($row['status'] === 'closed' || $row['status'] === 'completed') {
    $votingStatus = 'closed';
  }
  
  $rows[] = [
    'id' => intval($row['id']),
    'name' => $row['name'],
    'description' => $row['description'],
    'image_url' => $row['image_url'],
    'year' => intval($row['year']),
    'voting_start' => $row['voting_start'],
    'voting_end' => $row['voting_end'],
    'results_announced' => (bool)$row['results_announced'],
    'status' => $row['status'],
    'voting_status' => $votingStatus,
    'nominee_count' => intval($row['nominee_count']),
    'vote_count' => intval($row['vote_count']),
    'verified_vote_count' => intval($row['verified_vote_count'])
  ];
}

// Get overall stats
$statsRes = $conn->prepare("SELECT 
  COUNT(DISTINCT c.id) as total_categories,
  COUNT(DISTINCT n.id) as total_nominees,
  COUNT(DISTINCT v.id) as total_votes,
  COUNT(DISTINCT CASE WHEN v.verified = TRUE THEN v.id END) as verified_votes
  FROM categories c
  LEFT JOIN nominees n ON c.id = n.category_id AND n.status = 'approved'
  LEFT JOIN votes v ON c.id = v.category_id
  WHERE c.year = ?");
$statsRes->bind_param('i', $year);
$statsRes->execute();
$stats = $statsRes->get_result()->fetch_assoc();

json_out([
  'categories' => $rows,
  'stats' => [
    'total_categories' => intval($stats['total_categories']),
    'total_nominees' => intval($stats['total_nominees']),
    'total_votes' => intval($stats['total_votes']),
    'verified_votes' => intval($stats['verified_votes']),
    'year' => $year
  ]
]);
