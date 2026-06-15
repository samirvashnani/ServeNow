<?php


require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    redirectTo('index.php');
}

$error = '';

$cat_query = "SELECT id, name, icon_emoji FROM service_categories WHERE is_active = 1 ORDER BY display_order ASC";
$categories_result = $conn->query($cat_query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $experience = (int)$_POST['experience'];
    $area = sanitize($_POST['area']);
    $city = sanitize($_POST['city']);
    $selected_categories = isset($_POST['categories']) ? explode(',', $_POST['categories']) : [];

    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($area) || empty($city) || empty($selected_categories)) {
        $error = "All fields and at least one service category are required.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Please enter a valid 10-digit mobile number.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
        $stmt->bind_param("ss", $email, $phone);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = "An account with this email or phone number already exists.";
        }
        $stmt->close();

        if (empty($error)) {
            $conn->begin_transaction();

            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = 'provider';
                $is_active = 0; // Inactive until OTP is verified

                $stmt1 = $conn->prepare("INSERT INTO users (name, email, password, phone, role, area, city, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt1->bind_param("sssssssi", $name, $email, $hashed_password, $phone, $role, $area, $city, $is_active);
                $stmt1->execute();
                $provider_id = $stmt1->insert_id;
                $stmt1->close();

                $stmt2 = $conn->prepare("INSERT INTO provider_profiles (user_id, experience_years) VALUES (?, ?)");
                $stmt2->bind_param("ii", $provider_id, $experience);
                $stmt2->execute();
                $stmt2->close();

                $stmt3 = $conn->prepare("INSERT INTO provider_services (provider_id, category_id) VALUES (?, ?)");
                foreach ($selected_categories as $cat_id) {
                    $c_id = (int)$cat_id;
                    $stmt3->bind_param("ii", $provider_id, $c_id);
                    $stmt3->execute();
                }
                $stmt3->close();

                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                $stmt4 = $conn->prepare("INSERT INTO provider_availability (provider_id, day_of_week, start_time, end_time, is_holiday) VALUES (?, ?, ?, ?, ?)");
                $start = '09:00:00';
                $end = '18:00:00';
                foreach ($days as $day) {
                    $is_holiday = ($day === 'Sunday') ? 1 : 0;
                    $stmt4->bind_param("isssi", $provider_id, $day, $start, $end, $is_holiday);
                    $stmt4->execute();
                }
                $stmt4->close();

                $conn->commit();

                // GENERATE OTP, SEND EMAIL, AND ROUTE TO VERIFICATION SCREEN
                $otp = generateOTP();
                emailOTP($email, $otp);

                // Set temporary session vars for verification
                $_SESSION['verify_user_id'] = $provider_id;
                $_SESSION['verify_email'] = $email;
                $_SESSION['verify_role'] = $role;
                $_SESSION['verify_otp'] = $otp;

                redirectTo('auth/verify_account.php');
            } catch (Exception $e) {
                $conn->rollback();
                $error = "System error during registration. Please try again.";
                error_log("Provider Registration Error: " . $e->getMessage());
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
    <title>Join as Provider - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .provider-wizard-wrapper {
            padding-top: 100px;
            padding-bottom: 60px;
            min-height: 100vh;
            background: var(--bg);
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .service-select-card {
            border: 2px solid var(--border);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            min-height: 130px;
        }

        .service-select-card:hover {
            border-color: var(--saffron);
            transform: translateY(-4px);
            box-shadow: var(--shadow);
        }

        .service-select-card.selected {
            border-color: var(--navy);
            background: var(--navy);
            color: white;
            box-shadow: var(--shadow-lg);
            transform: translateY(-4px);
        }

        .service-select-card.selected .cat-name {
            color: white;
        }

        .service-select-card.selected .cat-icon {
            background: rgba(255, 255, 255, 0.15);
            transform: scale(1.1);
        }

        @media (max-width: 480px) {
            .hide-mobile {
                display: none;
            }

            .provider-wizard-wrapper {
                padding-top: 90px;
            }

            .auth-card {
                padding: 24px 20px;
                border-radius: 16px;
                border: none;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-logo">
                <div class="logo-icon">S</div>Serve<span>Now</span> <span class="hide-mobile" style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); margin-left: 8px;">For Providers</span>
            </a>
            <div class="navbar-actions">
                <a href="auth/login.php" class="btn btn-outline btn-sm" style="font-weight: 700;">Provider Login</a>
            </div>
        </div>
    </nav>

    <div class="provider-wizard-wrapper">
        <div class="container-sm" style="width: 100%;">

            <?php if (!empty($error)): ?>
                <div class="status-banner banner-dispute mb-24">
                    <div class="banner-icon">⚠️</div>
                    <div class="banner-content">
                        <div class="banner-title">Registration Failed</div>
                        <div class="banner-text"><?php echo $error; ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form id="provider-form" method="POST" action="" class="auth-card mx-auto" style="max-width: 600px;">
                <input type="hidden" name="categories" id="categories-input" value="">

                <!-- STEP 1 -->
                <div id="step-1">
                    <div class="wizard-progress mb-24">
                        <div class="wizard-step active"></div>
                        <div class="wizard-step"></div>
                        <div class="wizard-step"></div>
                    </div>
                    <h2 class="auth-title mb-8">What services do you offer?</h2>
                    <p class="auth-subtitle mb-24">Select all categories that apply to your expertise.</p>
                    <div class="category-grid mb-32">
                        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                            <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                <div class="category-card service-select-card" onclick="toggleService(this, <?= $cat['id'] ?>)">
                                    <div class="cat-icon"><?= $cat['icon_emoji'] ?></div>
                                    <div class="cat-name"><?= htmlspecialchars($cat['name']) ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-navy btn-full" onclick="nextStep(1, 2)" style="padding: 16px; font-size: 1.1rem;">Continue to Next Step &rarr;</button>
                </div>

                <!-- STEP 2 -->
                <div id="step-2" class="hidden">
                    <button type="button" class="wizard-back" onclick="prevStep(2, 1)">&larr; Back to Services</button>
                    <div class="wizard-progress mb-24 mt-12">
                        <div class="wizard-step done"></div>
                        <div class="wizard-step active"></div>
                        <div class="wizard-step"></div>
                    </div>
                    <h2 class="auth-title mb-8">Your Experience</h2>
                    <p class="auth-subtitle mb-24">Help customers trust your profile.</p>
                    <div class="form-group">
                        <label class="form-label">Years of Professional Experience <span class="required">*</span></label>
                        <select name="experience" id="experience" class="form-control" required style="padding: 14px;">
                            <option value="">Select experience level</option>
                            <option value="1">0 - 1 Years</option>
                            <option value="3">1 - 3 Years</option>
                            <option value="5">3 - 5 Years</option>
                            <option value="10">5+ Years</option>
                        </select>
                    </div>
                    <div class="grid-2 mt-24">
                        <div class="form-group"><label class="form-label">City you serve <span class="required">*</span></label><input type="text" name="city" id="city" class="form-control" placeholder="e.g. Pune" required style="padding: 14px;"></div>
                        <div class="form-group"><label class="form-label">Primary Area <span class="required">*</span></label><input type="text" name="area" id="area" class="form-control" placeholder="e.g. Kothrud" required style="padding: 14px;"></div>
                    </div>
                    <button type="button" class="btn btn-navy btn-full mt-24" onclick="nextStep(2, 3)" style="padding: 16px; font-size: 1.1rem;">Continue to Final Step &rarr;</button>
                </div>

                <!-- STEP 3 -->
                <div id="step-3" class="hidden">
                    <button type="button" class="wizard-back" onclick="prevStep(3, 2)">&larr; Back to Experience</button>
                    <div class="wizard-progress mb-24 mt-12">
                        <div class="wizard-step done"></div>
                        <div class="wizard-step done"></div>
                        <div class="wizard-step active"></div>
                    </div>
                    <h2 class="auth-title mb-8">Create Account</h2>
                    <p class="auth-subtitle mb-24">We'll use this to send you job leads.</p>
                    <div class="form-group"><label class="form-label">Full Name <span class="required">*</span></label><input type="text" name="name" class="form-control" placeholder="e.g. Suresh Kumar" required></div>
                    <div class="form-group"><label class="form-label">Email Address <span class="required">*</span></label><input type="email" name="email" class="form-control" placeholder="provider@example.com" required></div>
                    <div class="form-group"><label class="form-label">Mobile Number <span class="required">*</span></label>
                        <div class="input-group"><span class="input-prefix">+91</span><input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" placeholder="10-digit number" required></div>
                    </div>
                    <div class="form-group"><label class="form-label">Create Password <span class="required">*</span></label><input type="password" name="password" class="form-control" minlength="8" required></div>
                    <button type="submit" class="btn btn-primary btn-full mt-24" style="padding: 16px; font-size: 1.1rem;">Create Account & Verify</button>
                </div>

            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/provider_join.js"></script>
</body>

</html>