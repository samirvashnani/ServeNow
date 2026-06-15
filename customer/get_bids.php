<?php


require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isCustomer()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$request_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;

if ($request_id === 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid request ID']);
    exit();
}

// 1. Verify Request Ownership
$check_stmt = $conn->prepare("SELECT id FROM service_requests WHERE id = ? AND customer_id = ?");
$check_stmt->bind_param("ii", $request_id, $user_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit();
}
$check_stmt->close();

// 2. Fetch Bids with Provider Profile Data
$sql = "SELECT b.id, b.amount, b.estimated_duration_mins, b.message, b.status, b.placed_at,
               u.name as provider_name,
               p.reputation_score, p.punctuality_rate, p.price_honesty_rate, p.rehire_rate, p.total_jobs_completed
        FROM bids b
        JOIN users u ON b.provider_id = u.id
        LEFT JOIN provider_profiles p ON u.id = p.user_id
        WHERE b.request_id = ?
        ORDER BY b.amount ASC"; // Sort by lowest price first

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

$bids = [];
$total_amount = 0;

while ($row = $result->fetch_assoc()) {
    $bids[] = $row;
    $total_amount += $row['amount'];
}

$stmt->close();

// 3. Calculate Market Average
$market_avg = 0;
if (count($bids) > 0) {
    $market_avg = round($total_amount / count($bids));
}

// Return JSON payload
echo json_encode([
    'success' => true,
    'bids' => $bids,
    'market_avg' => $market_avg
]);
