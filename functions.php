<?php


require_once 'config.php';
require_once 'mailer.php';

// Authentication & Users
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function getUser()
{
    global $conn;
    if (!isLoggedIn()) return null;

    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, name, email, phone, role, area, city, profile_photo, is_active FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function isCustomer()
{
    $user = getUser();
    return $user && $user['role'] === 'customer';
}

function isProvider()
{
    $user = getUser();
    return $user && $user['role'] === 'provider';
}

function isAdmin()
{
    $user = getUser();
    return $user && $user['role'] === 'admin';
}

// Utilities
function redirectTo($url)
{
    header("Location: " . BASE_URL . "/" . $url);
    exit();
}

function sanitize($input)
{
    global $conn;
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $conn->real_escape_string($input);
}

function jsonResponse($data)
{
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// OTP Management
function generateOTP()
{
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

function sendOTP($email, $otp)
{
    return emailOTP($email, $otp);
}

// Core Business Logic
function recalculateReputation($provider_id)
{
    global $conn;
    // Calculate averages from reviews where reviewed_id is the provider
    $sql = "SELECT 
                AVG(arrived_on_time) as punctuality,
                AVG(CASE WHEN amount_as_agreed = 'yes' THEN 1 ELSE 0 END) as price_honesty,
                AVG(work_quality) as quality,
                AVG(behavior_score) as behavior,
                AVG(would_rehire) as rehire_rate,
                COUNT(id) as total_jobs
            FROM reviews 
            WHERE reviewed_id = ? AND reviewer_role = 'customer'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();

    if ($stats['total_jobs'] > 0) {
        $punctuality = $stats['punctuality'] * 100; // 0 or 1 to percentage
        $honesty = $stats['price_honesty'] * 100;
        $rehire = $stats['rehire_rate'] * 100;
        $reputation = ($stats['quality'] + $stats['behavior']) / 2; // out of 5

        $updateSql = "UPDATE provider_profiles SET 
                      reputation_score = ?, punctuality_rate = ?, price_honesty_rate = ?, 
                      professionalism_score = ?, rehire_rate = ?, total_jobs_completed = ? 
                      WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("ddddiii", $reputation, $punctuality, $honesty, $stats['behavior'], $rehire, $stats['total_jobs'], $provider_id);
        $updateStmt->execute();
    }
}

function matchProviders($category_id, $area, $date, $start, $end)
{
    global $conn;
    $day_of_week = date('l', strtotime($date)); // e.g., 'Monday'

    // Find active providers in the requested category, matching the area, available on the requested day/time
    $sql = "SELECT u.id, u.name, u.email, u.phone, p.reputation_score 
            FROM users u
            JOIN provider_services ps ON u.id = ps.provider_id
            JOIN provider_profiles p ON u.id = p.user_id
            JOIN provider_availability pa ON u.id = pa.provider_id
            WHERE u.role = 'provider' 
            AND u.is_active = 1
            AND u.area = ? 
            AND ps.category_id = ?
            AND pa.day_of_week = ?
            AND pa.is_holiday = 0
            AND pa.start_time <= ? 
            AND pa.end_time >= ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sisss", $area, $category_id, $day_of_week, $start, $end);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
