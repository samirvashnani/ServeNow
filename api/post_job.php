<?php


require_once '../config.php';
require_once '../functions.php';

// Ensure JSON response
header('Content-Type: application/json');

// Security: Must be logged in and a customer
if (!isLoggedIn() || !isCustomer()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Get JSON POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid data payload.']);
    exit();
}

// Sanitize inputs
$category_id = (int) $data['category_id'];
$subcategory_id = (int) $data['subcategory_id'];
$options_json = $data['options_json']; // Store exactly as JSON string
$job_date = sanitize($data['job_date']);
$time_slot = sanitize($data['time_slot']);
$address = sanitize($data['address']);
$notes = isset($data['notes']) ? sanitize($data['notes']) : '';

// Basic validation
if (empty($category_id) || empty($job_date) || empty($time_slot) || empty($address)) {
    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields.']);
    exit();
}

// Fetch subcategory name for the title
$title = "Service Request";
$sub_stmt = $conn->prepare("SELECT name FROM service_subcategories WHERE id = ?");
if ($sub_stmt) {
    $sub_stmt->bind_param("i", $subcategory_id);
    $sub_stmt->execute();
    $sub_res = $sub_stmt->get_result()->fetch_assoc();
    if ($sub_res) $title = $sub_res['name'] . " Request";
    $sub_stmt->close();
}

// Get user area
$user = getUser();
$area = isset($user['area']) ? $user['area'] : '';

// Parse Time Slot to start and end times for DB
$start_time = '09:00:00';
$end_time = '18:00:00';
if (strpos($time_slot, 'Morning') !== false) {
    $start_time = '08:00:00';
    $end_time = '12:00:00';
} elseif (strpos($time_slot, 'Afternoon') !== false) {
    $start_time = '12:00:00';
    $end_time = '16:00:00';
} elseif (strpos($time_slot, 'Evening') !== false) {
    $start_time = '16:00:00';
    $end_time = '20:00:00';
}

// Insert strictly into the `service_requests` table (matching Master Build Doc Table 9)
$sql = "INSERT INTO service_requests (customer_id, category_id, subcategory_id, title, description, location, area, requested_date, start_time, end_time, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open')";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("iiisssssss", $user_id, $category_id, $subcategory_id, $title, $notes, $address, $area, $job_date, $start_time, $end_time);

    if ($stmt->execute()) {
        $request_id = $stmt->insert_id;

        // Insert selected options into `request_selections` (Table 10)
        $options_array = json_decode($options_json, true);
        if (!empty($options_array) && is_array($options_array)) {
            $opt_sql = "INSERT INTO request_selections (request_id, group_id, selected_option_id) VALUES (?, ?, ?)";
            $opt_stmt = $conn->prepare($opt_sql);
            if ($opt_stmt) {
                foreach ($options_array as $group_id => $opt_data) {
                    $g_id = (int)$group_id;
                    $o_id = (int)$opt_data['id'];
                    $opt_stmt->bind_param("iii", $request_id, $g_id, $o_id);
                    $opt_stmt->execute();
                }
                $opt_stmt->close();
            }
        }

        // Clear any hidden PHP warnings before outputting JSON
        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => true, 'job_id' => $request_id]);
    } else {
        error_log("DB Insert Error: " . $stmt->error);
        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => false, 'error' => 'Database error occurred.']);
    }
    $stmt->close();
} else {
    error_log("DB Prepare Error: " . $conn->error);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'error' => 'Failed to prepare query.']);
}
