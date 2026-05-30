<?php
// categories.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
require_once '../admin/includes/db.php';
$result = $conn->query("SELECT id, name, slug FROM categories ORDER BY name");
$cats = [];
while ($row = $result->fetch_assoc()) $cats[] = $row;
echo json_encode($cats);
?>
