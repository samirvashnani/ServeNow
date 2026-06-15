<?php


require_once '../config.php';
require_once '../functions.php';

if (!isLoggedIn() || !isProvider()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id === 0) {
    redirectTo('provider/dashboard.php');
}

// Fetch Job Details
$sql = "SELECT j.*, sr.title, u.name as customer_name
        FROM jobs j
        JOIN service_requests sr ON j.request_id = sr.id
        JOIN users u ON j.customer_id = u.id
        WHERE j.id = ? AND j.provider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $job_id, $user['id']);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job || $job['status'] !== 'completed') {
    redirectTo('provider/dashboard.php'); // Can only review completed jobs
}

// Check if already reviewed
$rev_stmt = $conn->prepare("SELECT id FROM reviews WHERE job_id = ? AND reviewer_role = 'provider'");
$rev_stmt->bind_param("i", $job_id);
$rev_stmt->execute();
$already_reviewed = $rev_stmt->get_result()->num_rows > 0;
$rev_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rate Customer - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
            padding-top: 70px;
        }

        .container-sm {
            max-width: 600px;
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
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 32px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 0.95rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 1rem;
            color: #1E293B;
            background: #F8FAFC;
            outline: none;
            transition: 0.2s;
        }

        .form-control:focus {
            border-color: #F59E0B;
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
        }
    </style>
</head>

<body>

    <nav class="navbar" style="position: fixed; top: 0; left: 0; right: 0; height: 70px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid #E5E7EB; z-index: 100;">
        <div style="width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; height: 100%; display: flex; justify-content: space-between; align-items: center;">
            <a href="dashboard.php" style="text-decoration: none; font-size: 1.5rem; font-weight: 800; color: #111827;">Serve<span style="color: #F59E0B;">Now</span></a>
            <a href="manage_job.php?id=<?= $job_id ?>" class="btn btn-outline btn-sm">&larr; Back to Job</a>
        </div>
    </nav>

    <main class="container-sm fade-in">
        <div style="text-align: center; margin-bottom: 32px;">
            <h1 style="font-size: 2rem; font-weight: 800; color: #111827; margin-bottom: 8px;">Rate Your Customer</h1>
            <p style="color: #64748B; font-weight: 500;">Your feedback keeps our marketplace safe.</p>
        </div>

        <div class="auth-card">
            <?php if ($already_reviewed): ?>
                <div style="text-align: center;">
                    <div style="font-size: 4rem; margin-bottom: 16px;">✅</div>
                    <h2 style="font-size: 1.5rem; color: #111827; font-weight: 800; margin-bottom: 8px;">Review Submitted</h2>
                    <p style="color: #64748B; margin-bottom: 24px;">You have already rated this customer. Thank you for your feedback!</p>
                    <a href="dashboard.php" class="btn btn-primary" style="width: 100%;">Return to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="summary-box">
                    <div style="font-size: 0.9rem; color: #64748B; margin-bottom: 4px;">Job Title</div>
                    <div style="font-weight: 700; color: #111827; margin-bottom: 12px;"><?= htmlspecialchars($job['title']) ?></div>
                    <div style="font-size: 0.9rem; color: #64748B; margin-bottom: 4px;">Customer Name</div>
                    <div style="font-weight: 700; color: #111827;"><?= htmlspecialchars($job['customer_name']) ?></div>
                </div>

                <form id="provider-review-form" onsubmit="submitProviderReview(event)">
                    <input type="hidden" id="job_id" value="<?= $job['id'] ?>">

                    <div class="form-group">
                        <label class="form-label">Customer Cooperation (1-5) <span style="color: #EF4444;">*</span></label>
                        <select id="customer_cooperation" class="form-control" required>
                            <option value="">Select rating...</option>
                            <option value="5">5 - Highly Cooperative & Polite</option>
                            <option value="4">4 - Good</option>
                            <option value="3">3 - Average</option>
                            <option value="2">2 - Difficult to deal with</option>
                            <option value="1">1 - Very Uncooperative</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Was the job description accurate? <span style="color: #EF4444;">*</span></label>
                        <select id="description_accurate" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="1">Yes, completely accurate</option>
                            <option value="0">No, the actual work was different</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Did the customer cause delays? <span style="color: #EF4444;">*</span></label>
                        <select id="caused_delays" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="0">No, everything went smoothly</option>
                            <option value="1">Yes, they caused delays</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Payment Status <span style="color: #EF4444;">*</span></label>
                        <select id="payment_status" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="paid_full">Paid in Full (₹<?= number_format($job['agreed_amount']) ?>)</option>
                            <option value="paid_less">Paid Less Than Agreed</option>
                            <option value="refused">Refused to Pay</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 32px;">
                        <label class="form-label">Would you work with them again? <span style="color: #EF4444;">*</span></label>
                        <select id="would_work_again" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="1">Yes, definitely</option>
                            <option value="0">No</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-size: 1.05rem;" id="submit-btn">Submit Rating</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        async function submitProviderReview(e) {
            e.preventDefault();
            const btn = document.getElementById('submit-btn');
            btn.innerText = "Submitting...";
            btn.disabled = true;

            const payload = {
                job_id: document.getElementById('job_id').value,
                customer_cooperation: document.getElementById('customer_cooperation').value,
                description_accurate: document.getElementById('description_accurate').value,
                caused_delays: document.getElementById('caused_delays').value,
                payment_status: document.getElementById('payment_status').value,
                would_work_again: document.getElementById('would_work_again').value
            };

            const response = await apiCall('../api/submit_provider_review.php', payload, 'POST');

            if (response.success) {
                showToast("Feedback submitted securely!", "success");
                setTimeout(() => window.location.reload(), 1500);
            } else {
                showToast(response.error || "Failed to submit review.", "error");
                btn.innerText = "Submit Rating";
                btn.disabled = false;
            }
        }
    </script>
</body>

</html>