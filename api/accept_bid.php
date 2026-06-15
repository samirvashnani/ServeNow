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
if (!$data || !isset($data['bid_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data payload.']);
    exit();
}

$bid_id = (int) $data['bid_id'];

// 1. Verify the bid belongs to an OPEN request owned by this customer
$sql = "SELECT b.id, b.request_id, b.provider_id, b.amount, sr.title, sr.requested_date, sr.start_time, u.email as provider_email 
        FROM bids b
        JOIN service_requests sr ON b.request_id = sr.id
        JOIN users u ON b.provider_id = u.id
        WHERE b.id = ? AND sr.customer_id = ? AND sr.status = 'open'";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'error' => 'Query error: ' . $conn->error]);
    exit();
}
$stmt->bind_param("ii", $bid_id, $customer_id);
$stmt->execute();
$bid_info = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$bid_info) {
    echo json_encode(['success' => false, 'error' => 'Bid not found or request is already closed.']);
    exit();
}

$request_id = $bid_info['request_id'];
$provider_id = $bid_info['provider_id'];
$agreed_amount = $bid_info['amount'];

// START TRANSACTION (Crucial for data integrity)
$conn->begin_transaction();

try {
    // 1. Mark the winning bid as accepted
    $stmt1 = $conn->prepare("UPDATE bids SET status = 'accepted' WHERE id = ?");
    if (!$stmt1) throw new Exception("Bids update failed: " . $conn->error);
    $stmt1->bind_param("i", $bid_id);
    $stmt1->execute();
    $stmt1->close();

    // 2. Mark all OTHER bids for this request as rejected
    $stmt2 = $conn->prepare("UPDATE bids SET status = 'rejected' WHERE request_id = ? AND id != ?");
    if (!$stmt2) throw new Exception("Other bids update failed: " . $conn->error);
    $stmt2->bind_param("ii", $request_id, $bid_id);
    $stmt2->execute();
    $stmt2->close();

    // 3. Update the Service Request status to scheduled
    $stmt3 = $conn->prepare("UPDATE service_requests SET status = 'scheduled' WHERE id = ?");
    if (!$stmt3) throw new Exception("Request update failed: " . $conn->error);
    $stmt3->bind_param("i", $request_id);
    $stmt3->execute();
    $stmt3->close();

    // 4. Create the official Job record (Removed bid_id to prevent schema mismatch)
    $stmt4 = $conn->prepare("INSERT INTO jobs (request_id, customer_id, provider_id, scheduled_date, scheduled_start, agreed_amount, status) 
                             VALUES (?, ?, ?, ?, ?, ?, 'scheduled')");
    if (!$stmt4) throw new Exception("Job insert failed: " . $conn->error);

    // Bind: integer, integer, integer, string, string, double
    $stmt4->bind_param("iiissd", $request_id, $customer_id, $provider_id, $bid_info['requested_date'], $bid_info['start_time'], $agreed_amount);
    $stmt4->execute();
    $job_id = $stmt4->insert_id;
    $stmt4->close();

    // COMMIT TRANSACTION
    $conn->commit();

    // Fire Email Notification to Provider (Non-blocking)
    if (function_exists('emailBidAccepted')) {
        emailBidAccepted($bid_info['provider_email'], [
            'title' => $bid_info['title'],
            'date' => date('d M Y', strtotime($bid_info['requested_date'])),
            'time' => date('h:i A', strtotime($bid_info['start_time']))
        ]);
    }

    echo json_encode(['success' => true, 'job_id' => $job_id]);
} catch (Exception $e) {
    // ROLLBACK if anything fails
    $conn->rollback();
    error_log("Accept Bid Error: " . $e->getMessage());
    // Print the exact MySQL error to the frontend toast so we know what went wrong!
    echo json_encode(['success' => false, 'error' => 'Database Error: ' . $e->getMessage()]);
}
