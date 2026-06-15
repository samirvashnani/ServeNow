<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check: Ensure they are in the verification flow
if (!isset($_SESSION['verify_user_id']) || !isset($_SESSION['verify_email'])) {
    redirectTo('auth/login.php');
}

$error = '';
$success = '';

// Handle Resend OTP
if (isset($_POST['action']) && $_POST['action'] === 'resend') {
    $new_otp = generateOTP();
    emailOTP($_SESSION['verify_email'], $new_otp);
    $_SESSION['verify_otp'] = $new_otp;
    $success = "A fresh verification code has been sent to your email.";
}

// Handle OTP Verification
if (isset($_POST['action']) && $_POST['action'] === 'verify') {
    $entered_otp = sanitize($_POST['otp']);

    if (empty($entered_otp)) {
        $error = "Please enter the verification code.";
    } elseif ($entered_otp === $_SESSION['verify_otp']) {
        // Correct OTP! Activate the account in database
        $stmt = $conn->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['verify_user_id']);

        if ($stmt->execute()) {
            // Log them in natively
            $_SESSION['user_id'] = $_SESSION['verify_user_id'];
            $role = $_SESSION['verify_role'];

            // Clear verification session vars
            unset($_SESSION['verify_user_id']);
            unset($_SESSION['verify_email']);
            unset($_SESSION['verify_role']);
            unset($_SESSION['verify_otp']);

            // Redirect based on role
            if ($role === 'provider') redirectTo('provider/dashboard.php');
            else redirectTo('customer/dashboard.php');
        } else {
            $error = "Database error. Could not activate account.";
        }
        $stmt->close();
    } else {
        $error = "Invalid verification code. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Verify Account - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .otp-input-center {
            text-align: center;
            letter-spacing: 8px;
            font-size: 1.5rem;
            font-weight: 700;
            padding: 16px;
        }
    </style>
</head>

<body style="background: var(--bg);">

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="../index.php" class="navbar-logo">
                <div class="logo-icon">S</div>Serve<span>Now</span>
            </a>
            <div class="navbar-actions">
                <a href="../index.php" class="btn btn-outline btn-sm">Back Home</a>
            </div>
        </div>
    </nav>

    <div class="auth-wrapper section-pad" style="padding-top: 100px;">
        <div class="auth-card" style="max-width: 480px; margin: 0 auto;">

            <div style="font-size: 3rem; text-align: center; margin-bottom: 16px;">✉️</div>
            <h2 class="auth-title text-center">Verify Your Email</h2>
            <p class="auth-subtitle text-center mb-24">
                We sent a 6-digit code to <strong><?= htmlspecialchars($_SESSION['verify_email']) ?></strong>
            </p>

            <?php if (!empty($error)): ?>
                <div class="status-banner banner-dispute mb-16">
                    <div class="banner-icon">⚠️</div>
                    <div class="banner-content">
                        <div class="banner-text"><?= $error ?></div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="status-banner banner-success mb-16">
                    <div class="banner-icon">✅</div>
                    <div class="banner-content">
                        <div class="banner-text"><?= $success ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="verify">
                <div class="form-group">
                    <label class="form-label text-center" style="display: block; width: 100%;">Enter 6-digit code</label>
                    <input type="text" name="otp" class="form-control otp-input-center" maxlength="6" required autocomplete="off" autofocus>
                </div>
                <button type="submit" class="btn btn-navy btn-full mt-16" style="padding: 14px; font-size: 1.1rem;">Verify & Continue</button>
            </form>

            <div class="separator mt-24 mb-24"></div>

            <form method="POST" action="" style="text-align: center;">
                <input type="hidden" name="action" value="resend">
                <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 12px;">Didn't receive the email?</p>
                <button type="submit" class="btn btn-outline btn-sm">Resend Code</button>
            </form>

        </div>
    </div>

</body>

</html>