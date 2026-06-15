<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check
if (!isLoggedIn() || !isCustomer()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id === 0) {
    redirectTo('customer/dashboard.php');
}

// Fetch Job and Provider Details
$sql = "SELECT j.*, sr.title, u.name as provider_name, p.reputation_score
        FROM jobs j
        JOIN service_requests sr ON j.request_id = sr.id
        JOIN users u ON j.provider_id = u.id
        LEFT JOIN provider_profiles p ON u.id = p.user_id
        WHERE j.id = ? AND j.customer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $job_id, $user['id']);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    redirectTo('customer/dashboard.php'); // Security block
}

// If already completed, don't let them review again
if ($job['status'] === 'completed') {
    $already_reviewed = true;
} else {
    $already_reviewed = false;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Confirm & Review - ServeNow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
            padding-top: 70px;
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(229, 231, 235, 0.5);
            z-index: 1000;
            display: flex;
            align-items: center;
        }

        .navbar-inner {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-logo {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--navy);
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .navbar-logo span {
            color: var(--saffron);
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--navy);
            border-radius: 8px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .container-sm {
            max-width: 650px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .auth-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }

        .summary-box {
            background: #EEF2FF;
            border: 1px solid #C7D2FE;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 32px;
        }

        .summary-item {
            font-size: 0.95rem;
            color: #1E293B;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .summary-item span.label {
            font-weight: 600;
            color: #64748B;
        }

        .summary-item span.value {
            font-weight: 700;
            color: var(--navy);
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 1rem;
            color: #1E293B;
            background: #F8FAFC;
            transition: all 0.2s;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .btn-full {
            width: 100%;
            padding: 14px;
            font-size: 1.05rem;
            border-radius: 8px;
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="dashboard.php" class="navbar-logo">
                <div class="logo-icon">S</div>
                Serve<span>Now</span>
            </a>
            <div class="navbar-actions">
                <a href="dashboard.php" class="btn btn-outline" style="padding: 6px 12px; font-weight: 600; font-size: 0.85rem;">&larr; Dashboard</a>
            </div>
        </div>
    </nav>

    <main class="container-sm">
        <div style="text-align: center; margin-bottom: 32px;">
            <h1 style="font-size: 2rem; font-weight: 800; color: var(--navy); margin-bottom: 8px;">Job Completed?</h1>
            <p style="color: #64748B; font-weight: 500;">Confirm the service and rate your provider.</p>
        </div>

        <div class="auth-card fade-in">
            <?php if ($already_reviewed): ?>
                <div style="text-align: center;">
                    <div style="font-size: 4rem; margin-bottom: 16px;">🌟</div>
                    <h2 style="font-size: 1.5rem; color: var(--navy); font-weight: 800; margin-bottom: 8px;">Review Submitted</h2>
                    <p style="color: #64748B; margin-bottom: 24px;">Thank you for your feedback! The provider's reputation has been updated.</p>
                    <a href="dashboard.php" class="btn btn-primary btn-full">Return to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="summary-box">
                    <div class="summary-item">
                        <span class="label">Service</span>
                        <span class="value"><?= htmlspecialchars($job['title']) ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="label">Provider</span>
                        <span class="value"><?= htmlspecialchars($job['provider_name']) ?></span>
                    </div>
                    <div class="summary-item" style="margin-bottom: 0; padding-top: 8px; margin-top: 8px; border-top: 1px dashed #C7D2FE;">
                        <span class="label">Agreed Amount</span>
                        <span class="value" style="font-size: 1.2rem; color: var(--primary);">₹<?= number_format($job['agreed_amount']) ?></span>
                    </div>
                </div>

                <form id="review-form" onsubmit="submitReview(event)">
                    <input type="hidden" id="job_id" value="<?= $job['id'] ?>">

                    <div class="form-group">
                        <label class="form-label">1. Overall Work Quality (1-5 Stars) <span style="color: #EF4444;">*</span></label>
                        <select id="work_quality" class="form-control" required>
                            <option value="">Select rating...</option>
                            <option value="5">⭐⭐⭐⭐⭐ (Excellent)</option>
                            <option value="4">⭐⭐⭐⭐ (Good)</option>
                            <option value="3">⭐⭐⭐ (Average)</option>
                            <option value="2">⭐⭐ (Poor)</option>
                            <option value="1">⭐ (Terrible)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">2. Provider's Behavior & Professionalism <span style="color: #EF4444;">*</span></label>
                        <select id="behavior_score" class="form-control" required>
                            <option value="">Select rating...</option>
                            <option value="5">⭐⭐⭐⭐⭐ (Very Professional)</option>
                            <option value="4">⭐⭐⭐⭐ (Polite)</option>
                            <option value="3">⭐⭐⭐ (Average)</option>
                            <option value="2">⭐⭐ (Unprofessional)</option>
                            <option value="1">⭐ (Rude)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">3. Did they arrive on time? <span style="color: #EF4444;">*</span></label>
                        <select id="arrived_on_time" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="1">Yes, they were punctual</option>
                            <option value="0">No, they were late</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">4. Did they honor the agreed price? <span style="color: #EF4444;">*</span></label>
                        <select id="amount_as_agreed" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="yes">Yes, charged exactly ₹<?= number_format($job['agreed_amount']) ?></option>
                            <option value="no">No, they asked for more money</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">5. Would you hire them again? <span style="color: #EF4444;">*</span></label>
                        <select id="would_rehire" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="1">Yes, definitely</option>
                            <option value="0">No</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 32px;">
                        <label class="form-label">Additional Comments (Optional)</label>
                        <textarea id="comment" class="form-control" placeholder="Write a short review about your experience..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="submit-btn">Submit Review & Complete Job</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        async function submitReview(e) {
            e.preventDefault();

            const btn = document.getElementById('submit-btn');
            btn.innerText = "Submitting...";
            btn.disabled = true;

            const payload = {
                job_id: document.getElementById('job_id').value,
                work_quality: document.getElementById('work_quality').value,
                behavior_score: document.getElementById('behavior_score').value,
                arrived_on_time: document.getElementById('arrived_on_time').value,
                amount_as_agreed: document.getElementById('amount_as_agreed').value,
                would_rehire: document.getElementById('would_rehire').value,
                comment: document.getElementById('comment').value
            };

            const response = await apiCall('../api/submit_review.php', payload, 'POST');

            if (response.success) {
                showToast("Review submitted successfully!", "success");
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showToast(response.error || "Failed to submit review.", "error");
                btn.innerText = "Submit Review & Complete Job";
                btn.disabled = false;
            }
        }
    </script>
</body>

</html>