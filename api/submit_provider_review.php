<?php


require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isProvider()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access.']);
    exit();
}

$user = getUser();
$provider_id = $user['id'];

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['job_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid payload.']);
    exit();
}

$job_id = (int) $data['job_id'];
$customer_coop = (int) $data['customer_cooperation'];
$desc_accurate = (int) $data['description_accurate'];
$caused_delays = (int) $data['caused_delays'];
$payment_status = sanitize($data['payment_status']);
$would_work_again = (int) $data['would_work_again'];

// Validation
if ($customer_coop < 1 || !in_array($payment_status, ['paid_full', 'paid_less', 'refused'])) {
    echo json_encode(['success' => false, 'error' => 'Please fill all required fields correctly.']);
    exit();
}

// Validate Job
$sql = "SELECT id, customer_id, status FROM jobs WHERE id = ? AND provider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $job_id, $provider_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job || $job['status'] !== 'completed') {
    echo json_encode(['success' => false, 'error' => 'Job not found or not yet completed.']);
    exit();
}

// Check if already reviewed
$check = $conn->prepare("SELECT id FROM reviews WHERE job_id = ? AND reviewer_role = 'provider'");
$check->bind_param("i", $job_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Review already submitted.']);
    exit();
}
$check->close();

// Insert Review (Strictly matching DB schema for Provider reviewing Customer)
$rev_sql = "INSERT INTO reviews (job_id, reviewer_id, reviewer_role, reviewed_id, 
                                 customer_cooperation, description_accurate, caused_delays, 
                                 payment_status, would_work_again) 
            VALUES (?, ?, 'provider', ?, ?, ?, ?, ?, ?)";
$insert = $conn->prepare($rev_sql);

if ($insert) {
    // Bind: iiiiiisi (int, int, int, int, int, int, string, int)
    $insert->bind_param(
        "iiiiissi",
        $job_id,
        $provider_id,
        $job['customer_id'],
        $customer_coop,
        $desc_accurate,
        $caused_delays,
        $payment_status,
        $would_work_again
    );

    if ($insert->execute()) {
        echo json_encode(['success' => true]);
    } else {
        error_log("Provider Review Error: " . $insert->error);
        echo json_encode(['success' => false, 'error' => 'Database insert failed.']);
    }
    $insert->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Query preparation failed.']);
}
