<?php
require __DIR__ . '/db.php';
$conn = get_db();

$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$all = isset($_GET['all']) && $_GET['all'] === '1';
$include_pending = isset($_GET['include_pending']) && $_GET['include_pending'] === '1';

$where = [];
$params = [];
$types = '';

// If category_id is provided, filter by it
if ($category_id > 0) {
  $where[] = "n.category_id = ?";
  $params[] = $category_id;
  $types .= 'i';
}

// If not fetching all, filter by year
if (!$all && !$category_id) {
  $where[] = "c.year = ?";
  $params[] = $year;
  $types .= 'i';
}

// Status filter - only show approved unless include_pending is true
if (!$include_pending) {
  $where[] = "n.status = 'approved'";
}

$sql = "SELECT n.id, n.name, n.category_id, n.image_url, n.bio, n.website, 
               n.country, n.company_name, c.name as category_name, c.year,
               COUNT(DISTINCT v.id) as vote_count,
               COUNT(DISTINCT CASE WHEN v.verified = TRUE THEN v.id END) as verified_vote_count
        FROM nominees n
        JOIN categories c ON n.category_id = c.id
        LEFT JOIN votes v ON n.id = v.nominee_id";

if (!empty($where)) {
  $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " GROUP BY n.id, n.name, n.category_id, n.image_url, n.bio, n.website, 
                 n.country, n.company_name, c.name, c.year
          ORDER BY n.name";

if (!empty($params)) {
  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
} else {
  $res = $conn->query($sql);
}

$nominees = [];
while ($row = $res->fetch_assoc()) {
  $nominees[] = [
    'id' => intval($row['id']),
    'name' => $row['name'],
    'category_id' => intval($row['category_id']),
    'category_name' => $row['category_name'],
    'image_url' => $row['image_url'],
    'bio' => $row['bio'],
    'website' => $row['website'],
    'country' => $row['country'],
    'company_name' => $row['company_name'],
    'year' => intval($row['year']),
    'vote_count' => intval($row['vote_count']),
    'verified_vote_count' => intval($row['verified_vote_count'])
  ];
}

json_out(['nominees' => $nominees]);
