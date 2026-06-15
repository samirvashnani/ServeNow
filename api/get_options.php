<?php



require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['subcategory_id'])) {
    echo json_encode([]);
    exit;
}

$subcategory_id = (int)$_POST['subcategory_id'];

// 1. Fetch Option Groups for this subcategory
$groupQuery = "SELECT id as group_id, group_label as label 
               FROM service_option_groups 
               WHERE subcategory_id = ? 
               ORDER BY display_order ASC";

$stmt = $conn->prepare($groupQuery);
$stmt->bind_param("i", $subcategory_id);
$stmt->execute();
$groupResult = $stmt->get_result();

$response = [];

// Prepare the options query outside the loop for better performance
$optionQuery = "SELECT id, label, icon_emoji 
                FROM service_options 
                WHERE group_id = ? 
                ORDER BY display_order ASC";
$optStmt = $conn->prepare($optionQuery);

// 2. Loop through each group and fetch its corresponding options
while ($group = $groupResult->fetch_assoc()) {
    $optStmt->bind_param("i", $group['group_id']);
    $optStmt->execute();
    $optResult = $optStmt->get_result();

    $options = [];
    while ($opt = $optResult->fetch_assoc()) {
        $options[] = $opt;
    }

    // Nest the options inside the group array
    $group['options'] = $options;
    $response[] = $group;
}

// Return the nested JSON structure to browse.js
echo json_encode($response);
