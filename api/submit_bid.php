<?php


require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

// Security Check
if (!isLoggedIn() || !isProvider()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit();
}

$provider_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid data payload.']);
    exit();
}

// Sanitize & Validate Inputs
$request_id = (int) $data['request_id'];
$amount = (float) $data['amount'];
$duration = (int) $data['duration'];
$message = isset($data['message']) ? sanitize($data['message']) : '';

if (empty($request_id) || empty($amount) || empty($duration)) {
    echo json_encode(['success' => false, 'error' => 'Please provide price and duration.']);
    exit();
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Bid amount must be greater than zero.']);
    exit();
}

// 1. Verify Request exists and is OPEN
$check_sql = "SELECT id FROM service_requests WHERE id = ? AND status = 'open'";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'This request is no longer accepting bids.']);
    exit();
}
$stmt->close();

// 2. Prevent duplicate bids
$dup_sql = "SELECT id FROM bids WHERE request_id = ? AND provider_id = ?";
$stmt = $conn->prepare($dup_sql);
$stmt->bind_param("ii", $request_id, $provider_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'You have already placed a bid on this request.']);
    exit();
}
$stmt->close();

// 3. Insert the Bid
$insert_sql = "INSERT INTO bids (request_id, provider_id, amount, estimated_duration_mins, message, status) 
               VALUES (?, ?, ?, ?, ?, 'pending')";
$stmt = $conn->prepare($insert_sql);

if ($stmt) {
    $stmt->bind_param("iidis", $request_id, $provider_id, $amount, $duration, $message);

    if ($stmt->execute()) {
        // Clear output buffer to ensure pure JSON
        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => true, 'bid_id' => $stmt->insert_id]);
    } else {
        error_log("Bid Insert Error: " . $stmt->error);
        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => false, 'error' => 'Database error occurred.']);
    }
    $stmt->close();
} else {
    error_log("Bid Prepare Error: " . $conn->error);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'error' => 'Failed to prepare query.']);
}
