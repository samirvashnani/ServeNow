<?php


require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['email']) || empty($_POST['otp'])) {
    echo json_encode(['success' => false, 'message' => 'Email and OTP are required.']);
    exit;
}

$email = sanitize($_POST['email']);
$otp = sanitize($_POST['otp']);

if (!isset($_SESSION['otp_code']) || !isset($_SESSION['otp_email']) || !isset($_SESSION['otp_expires'])) {
    echo json_encode(['success' => false, 'message' => 'No OTP request found. Please request a new code.']);
    exit;
}

if (time() > $_SESSION['otp_expires']) {
    echo json_encode(['success' => false, 'message' => 'OTP has expired. Please request a new one.']);
    exit;
}

if ($email !== $_SESSION['otp_email'] || $otp !== $_SESSION['otp_code']) {
    echo json_encode(['success' => false, 'message' => 'Invalid OTP code.']);
    exit;
}

// OTP is valid, clear it for security
unset($_SESSION['otp_code']);
unset($_SESSION['otp_expires']);
// We keep $_SESSION['otp_email'] so the registration page can pre-fill it securely

$is_new_user = !$_SESSION['existing_user'];
$redirect_url = '';

if (!$is_new_user) {
    // Existing user: Log them in automatically
    $stmt = $conn->prepare("SELECT id, role, is_active FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user['is_active'] == 0) {
        echo json_encode(['success' => false, 'message' => 'Your account has been deactivated.']);
        exit;
    }

    $_SESSION['user_id'] = $user['id'];

    // Determine where to send them based on role
    if ($user['role'] === 'customer') {
        $redirect_url = 'customer/schedule.php'; // Continues the wizard flow
    } else if ($user['role'] === 'provider') {
        $redirect_url = 'provider/dashboard.php';
    } else {
        $redirect_url = 'admin/dashboard.php';
    }
} else {
    // New User: Set flag for registration page
    $_SESSION['register_email'] = $email;
    $redirect_url = 'auth/register_customer.php';
}

echo json_encode([
    'success' => true,
    'is_new_user' => $is_new_user,
    'redirect_url' => $redirect_url
]);
