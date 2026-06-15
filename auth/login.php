<?php

require_once '../config.php';
require_once '../functions.php';

// If already logged in, redirect them away from the login page based on their role
if (isLoggedIn()) {
    $user = getUser();
    if ($user['role'] === 'customer') redirectTo('customer/dashboard.php');
    if ($user['role'] === 'provider') redirectTo('provider/dashboard.php');
    if ($user['role'] === 'admin') redirectTo('admin/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        // Secure query to fetch user data using Prepared Statements
        $stmt = $conn->prepare("SELECT id, password, role, is_active FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                // 1. Check if the account is active / verified
                if ($row['is_active'] == 0) {
                    $error = "Your account is pending email verification. Please check your inbox or contact support.";
                }
                // 2. Verify the hashed password
                elseif (password_verify($password, $row['password'])) {
                    // Login successful!
                    $_SESSION['user_id'] = $row['id'];
                    $role = $row['role'];

                    // SMART REDIRECT LOGIC:
                    // If a customer logged in, we use JavaScript to check if they have a saved 'Draft'
                    // in their browser's sessionStorage. If they do, route to schedule.php. Otherwise, dashboard.
                    echo "<!DOCTYPE html><html><head><title>Authenticating...</title>
                          <style>body { font-family: 'Plus Jakarta Sans', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #fafaf8; color: #1a1f36; }</style>
                          </head><body>
                          <div style='text-align: center;'>
                            <div style='width: 40px; height: 40px; border: 3px solid #e5e7eb; border-top-color: #1a1f36; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 20px;'></div>
                            <h2>Authenticating...</h2>
                          </div>
                          <style>@keyframes spin { to { transform: rotate(360deg); } }</style>
                          <script>
                              document.addEventListener('DOMContentLoaded', function() {
                                  const draft = sessionStorage.getItem('serveNowDraft');
                                  if (draft && '$role' === 'customer') {
                                      window.location.href = '../customer/schedule.php';
                                  } else {
                                      window.location.href = '../$role/dashboard.php';
                                  }
                              });
                          </script>
                          </body></html>";
                    exit();
                } else {
                    $error = "Invalid password. Please try again.";
                }
            } else {
                $error = "No account found with that email address.";
            }
            $stmt->close();
        } else {
            $error = "Database connection error.";
            error_log("Login Query Failed: " . $conn->error);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - ServeNow</title>
    <!-- Premium Font -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Base CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <div class="auth-wrapper section-pad">
        <div class="auth-card">

            <div class="auth-logo">
                <a href="../index.php" style="text-decoration: none;">
                    <div class="logo-text">Serve<span>Now</span></div>
                </a>
            </div>

            <h2 class="auth-title">Welcome Back</h2>
            <p class="auth-subtitle">Login to manage your service requests and bids.</p>

            <!-- Error State UI -->
            <?php if (!empty($error)): ?>
                <div class="status-banner banner-dispute fade-in" style="margin-bottom: 24px;">
                    <div class="banner-icon">⚠️</div>
                    <div class="banner-content">
                        <div class="banner-title">Login Failed</div>
                        <div class="banner-text"><?php echo $error; ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required placeholder="name@example.com"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label class="form-label flex-between">
                        Password
                        <a href="#" style="font-size: 0.8rem; font-weight: 600; color: var(--blue);">Forgot?</a>
                    </label>
                    <input type="password" name="password" class="form-control" required placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-full mt-16" style="padding: 14px; font-size: 1.05rem;">Login to Account</button>
            </form>

            <div class="separator mt-24 mb-24"></div>

            <p class="text-center text-muted" style="font-size: 0.9rem;">
                New to ServeNow? <br>
                <a href="../index.php" style="font-weight: 700; color: var(--navy); margin-top: 8px; display: inline-block;">Find a Service & Register</a>
                <span style="margin: 0 8px;">|</span>
                <a href="../provider_join.php" style="font-weight: 700; color: var(--navy);">Join as Provider</a>
            </p>

        </div>
    </div>

    <!-- Global JS utilities -->
    <script src="../assets/js/main.js"></script>
</body>

</html>