<?php


require_once '../config.php';
require_once '../functions.php';

// Security: User must have verified their email via OTP to access this page
if (!isset($_SESSION['register_email'])) {
    redirectTo('index.php');
}

$email = $_SESSION['register_email'];
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $area = sanitize($_POST['area']);
    $city = sanitize($_POST['city']);

    // 1. Strict Empty Field Validation
    if (empty($name) || empty($phone) || empty($password) || empty($area) || empty($city)) {
        $error = "All fields are required.";
    }
    // 2. Strict Phone Format Validation (Exactly 10 digits)
    elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Security Alert: Please enter a valid 10-digit mobile number.";
    } else {
        // 3. Database Integrity Check: Prevent Duplicate Mobile Numbers
        $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
        if ($stmt) {
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "This mobile number is already registered. Please use another number.";
            }
            $stmt->close();
        } else {
            $error = "Database error. Please try again later.";
            error_log("Prepare Failed (Phone Check): " . $conn->error);
        }

        // If no errors, proceed with secure registration
        if (empty($error)) {
            // Hash password securely (never store plain text)
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';

            $insert_stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, area, city) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($insert_stmt) {
                $insert_stmt->bind_param("sssssss", $name, $email, $hashed_password, $phone, $role, $area, $city);

                if ($insert_stmt->execute()) {
                    // Log the user in securely
                    $_SESSION['user_id'] = $insert_stmt->insert_id;

                    // Clear the registration email from session
                    unset($_SESSION['register_email']);

                    // Route directly to the scheduling module to complete their job request
                    redirectTo('customer/schedule.php');
                } else {
                    $error = "Registration failed. Please try again.";
                    error_log("Insert Failed: " . $insert_stmt->error);
                }
                $insert_stmt->close();
            } else {
                $error = "System error during registration. Please try again.";
                error_log("Prepare Failed (Insert User): " . $conn->error);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Complete Registration - ServeNow</title>
    <!-- Premium Font -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Base CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <div class="auth-wrapper section-pad">
        <div class="auth-card">

            <div class="auth-logo">
                <div class="logo-text">Serve<span>Now</span></div>
            </div>

            <h2 class="auth-title">Complete Your Account</h2>
            <p class="auth-subtitle">Just a few details to get your account ready.</p>

            <!-- Error State UI -->
            <?php if (!empty($error)): ?>
                <div class="status-banner banner-dispute fade-in" style="margin-bottom: 24px;">
                    <div class="banner-icon">⚠️</div>
                    <div class="banner-content">
                        <div class="banner-title">Registration Issue</div>
                        <div class="banner-text"><?php echo $error; ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-group">
                    <label class="form-label">Email Address <span class="required">*</span></label>
                    <div class="verified-badge" style="margin-bottom: 0; width: 100%; display: flex;">
                        ✉️ <?php echo htmlspecialchars($email); ?> (Verified)
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <!-- Retain value if validation fails -->
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Rahul Sharma"
                        value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Mobile Number <span class="required">*</span></label>
                    <div class="input-group">
                        <span class="input-prefix">+91</span>
                        <input type="tel" name="phone" class="form-control"
                            pattern="[0-9]{10}" title="Please enter exactly 10 digits"
                            required placeholder="9876543210"
                            value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                    <div class="form-hint">Must be unique. Used by providers to contact you.</div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">City <span class="required">*</span></label>
                        <input type="text" name="city" class="form-control" required placeholder="e.g. Pune"
                            value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Area / Locality <span class="required">*</span></label>
                        <input type="text" name="area" class="form-control" required placeholder="e.g. Kothrud"
                            value="<?php echo isset($_POST['area']) ? htmlspecialchars($_POST['area']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Create Password <span class="required">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimum 8 characters">
                </div>

                <button type="submit" class="btn btn-primary btn-full mt-16">Create Account & Continue</button>
            </form>

        </div>
    </div>

    <!-- Global JS utilities -->
    <script src="../assets/js/main.js"></script>
    <script>
        // UX Enhancement: Block non-numeric characters from the phone field instantly
        document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
    </script>
</body>

</html>