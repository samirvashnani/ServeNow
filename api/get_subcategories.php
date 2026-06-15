<?php



// Include config using relative path since this is inside the /api folder
require_once '../config.php';
require_once '../functions.php';

// Set correct header for JSON response
header('Content-Type: application/json');

// Validate request method and parameter
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['category_id'])) {
    echo json_encode([]); // Return empty array on failure
    exit;
}

$category_id = (int)$_POST['category_id'];

// Secure prepared statement to prevent SQL Injection
$query = "SELECT id, name, icon_emoji, short_description 
          FROM service_subcategories 
          WHERE category_id = ? AND is_active = 1 
          ORDER BY display_order ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();

$subcategories = [];
while ($row = $result->fetch_assoc()) {
    $subcategories[] = $row;
}

// Return the data to browse.js
echo json_encode($subcategories);
