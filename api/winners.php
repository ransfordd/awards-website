<?php
require __DIR__ . '/db.php';
$conn = get_db();

$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$category_id = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

$where = ["w.year = ?"];
$params = [$year];
$types = 'i';

if ($category_id > 0) {
  $where[] = "w.category_id = ?";
  $params[] = $category_id;
  $types .= 'i';
}

$sql = "SELECT w.*, n.name as nominee_name, n.image_url, n.bio, n.website,
               n.company_name, n.country, c.name as category_name, c.image_url as category_image
        FROM winners w
        JOIN nominees n ON w.nominee_id = n.id
        JOIN categories c ON w.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY w.category_id, w.rank";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$winners = [];
while ($row = $res->fetch_assoc()) {
  $winners[] = [
    'id' => intval($row['id']),
    'year' => intval($row['year']),
    'category_id' => intval($row['category_id']),
    'nominee_id' => intval($row['nominee_id']),
    'rank' => intval($row['rank']),
    'vote_count' => intval($row['vote_count'] ?? 0),
    'nominee_name' => $row['nominee_name'],
    'image_url' => $row['image_url'],
    'bio' => $row['bio'],
    'website' => $row['website'],
    'company_name' => $row['company_name'],
    'country' => $row['country'],
    'category_name' => $row['category_name'],
    'category_image' => $row['category_image'],
    'announced_at' => $row['announced_at']
  ];
}

// Get available years
$yearsRes = $conn->query("SELECT DISTINCT year FROM winners ORDER BY year DESC");
$availableYears = [];
while ($yearRow = $yearsRes->fetch_assoc()) {
  $availableYears[] = intval($yearRow['year']);
}

json_out([
  'winners' => $winners, 
  'year' => $year,
  'available_years' => $availableYears
]);
?>

