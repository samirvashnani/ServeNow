<?php

require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

// Security Check
if (!isLoggedIn() || !isCustomer()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit();
}

$user = getUser();
$customer_id = $user['id'];

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['job_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data payload.']);
    exit();
}

$job_id = (int) $data['job_id'];
$work_quality = (int) $data['work_quality'];
$behavior_score = (int) $data['behavior_score'];
$arrived_on_time = (int) $data['arrived_on_time'];
$amount_as_agreed = sanitize($data['amount_as_agreed']);
$would_rehire = (int) $data['would_rehire'];

// FIX 1: Map the frontend's "no" to the strict ENUM 'charged_more' from your database
if ($amount_as_agreed === 'no') {
    $amount_as_agreed = 'charged_more';
}

// Validation
if ($work_quality < 1 || $behavior_score < 1 || !in_array($amount_as_agreed, ['yes', 'charged_more', 'charged_less'])) {
    echo json_encode(['success' => false, 'error' => 'Please fill in all required review fields.']);
    exit();
}

// Ensure the job exists, belongs to this customer, and is pending completion
$sql = "SELECT id, request_id, provider_id, status FROM jobs WHERE id = ? AND customer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $job_id, $customer_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    echo json_encode(['success' => false, 'error' => 'Job not found or access denied.']);
    exit();
}

if ($job['status'] === 'completed') {
    echo json_encode(['success' => false, 'error' => 'This job has already been reviewed and completed.']);
    exit();
}

// START TRANSACTION
$conn->begin_transaction();

try {
    // FIX 2: Perfectly matched to your DB schema. Removed comment field completely.
    $rev_sql = "INSERT INTO reviews (job_id, reviewer_id, reviewer_role, reviewed_id, 
                                     work_quality, behavior_score, arrived_on_time, 
                                     amount_as_agreed, would_rehire) 
                VALUES (?, ?, 'customer', ?, ?, ?, ?, ?, ?)";
    $stmt1 = $conn->prepare($rev_sql);

    if (!$stmt1) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Bind parameters: i = integer, s = string (for amount_as_agreed ENUM)
    $stmt1->bind_param(
        "iiiiiisi",
        $job_id,
        $customer_id,
        $job['provider_id'],
        $work_quality,
        $behavior_score,
        $arrived_on_time,
        $amount_as_agreed,
        $would_rehire
    );
    $stmt1->execute();
    $stmt1->close();

    // Update Job Status
    $stmt2 = $conn->prepare("UPDATE jobs SET status = 'completed' WHERE id = ?");
    $stmt2->bind_param("i", $job_id);
    $stmt2->execute();
    $stmt2->close();

    // Update Service Request Status
    $stmt3 = $conn->prepare("UPDATE service_requests SET status = 'completed' WHERE id = ?");
    $stmt3->bind_param("i", $job['request_id']);
    $stmt3->execute();
    $stmt3->close();

    // COMMIT DATA
    $conn->commit();

    // Recalculate Provider's Reputation
    if (function_exists('recalculateReputation')) {
        recalculateReputation($job['provider_id']);
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Submit Review Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
