<?php


require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit();
}

$user = getUser();
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['job_id']) || !isset($data['status'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid payload.']);
    exit();
}

$job_id = (int) $data['job_id'];
$new_status = sanitize($data['status']);

// Allowed status transitions
$allowed_statuses = ['provider_arrived', 'completion_pending', 'completed'];
if (!in_array($new_status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status transition.']);
    exit();
}

// Ensure the user updating it is actually part of this job
$role_col = ($user['role'] === 'provider') ? 'provider_id' : 'customer_id';

$check_sql = "SELECT id, request_id FROM jobs WHERE id = ? AND $role_col = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $job_id, $user['id']);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    echo json_encode(['success' => false, 'error' => 'Job not found or access denied.']);
    exit();
}

// START TRANSACTION
$conn->begin_transaction();

try {
    // Update Jobs table
    $up_job = $conn->prepare("UPDATE jobs SET status = ? WHERE id = ?");
    $up_job->bind_param("si", $new_status, $job_id);
    $up_job->execute();
    $up_job->close();

    // Sync the master Service Request table if it's completely finished
    if ($new_status === 'completed') {
        $up_req = $conn->prepare("UPDATE service_requests SET status = 'completed' WHERE id = ?");
        $up_req->bind_param("i", $job['request_id']);
        $up_req->execute();
        $up_req->close();
    }

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    error_log("Update Job Status Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error during update.']);
}
