<?php
require __DIR__ . '/db.php';
$conn = get_db();

// TODO: Add admin authentication check here

$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Total votes (verified)
$totalVotes = $conn->query("SELECT COUNT(*) as count FROM votes v JOIN categories c ON v.category_id = c.id WHERE v.verified = TRUE AND c.year = $year")->fetch_assoc()['count'];

// Total unverified votes
$unverifiedVotes = $conn->query("SELECT COUNT(*) as count FROM votes v JOIN categories c ON v.category_id = c.id WHERE v.verified = FALSE AND c.year = $year")->fetch_assoc()['count'];

// Pending nominations
$pendingNominations = $conn->query("SELECT COUNT(*) as count FROM nominations WHERE status = 'pending'")->fetch_assoc()['count'];

// Votes by category
$votesByCategory = [];
$res = $conn->query("SELECT c.id, c.name, COUNT(v.id) as vote_count 
                     FROM categories c 
                     LEFT JOIN votes v ON c.id = v.category_id AND v.verified = TRUE 
                     WHERE c.year = $year 
                     GROUP BY c.id, c.name");
while ($row = $res->fetch_assoc()) {
  $votesByCategory[] = $row;
}

// Top nominees
$topNominees = [];
$res = $conn->query("SELECT n.id, n.name, c.name as category, COUNT(v.id) as vote_count
                     FROM nominees n
                     JOIN categories c ON n.category_id = c.id
                     LEFT JOIN votes v ON n.id = v.nominee_id AND v.verified = TRUE
                     WHERE c.year = $year
                     GROUP BY n.id, n.name, c.name
                     ORDER BY vote_count DESC
                     LIMIT 10");
while ($row = $res->fetch_assoc()) {
  $topNominees[] = $row;
}

json_out([
  'year' => $year,
  'total_votes' => intval($totalVotes),
  'unverified_votes' => intval($unverifiedVotes),
  'pending_nominations' => intval($pendingNominations),
  'votes_by_category' => $votesByCategory,
  'top_nominees' => $topNominees
]);
?>

