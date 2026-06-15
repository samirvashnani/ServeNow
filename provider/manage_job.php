<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check
if (!isLoggedIn() || !isProvider()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$provider_id = $user['id'];
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id === 0) {
    redirectTo('provider/dashboard.php');
}

// Fetch Job and Customer Details
$sql = "SELECT j.*, sr.title, sr.description, sr.location, c.name as cat_name, 
               u.name as customer_name, u.phone as customer_phone, u.email as customer_email
        FROM jobs j
        JOIN service_requests sr ON j.request_id = sr.id
        JOIN service_categories c ON sr.category_id = c.id
        JOIN users u ON j.customer_id = u.id
        WHERE j.id = ? AND j.provider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $job_id, $provider_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) {
    redirectTo('provider/dashboard.php'); // Security: Not their job
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manage Job - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #F8FAFC;
        }

        .job-grid {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 32px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .job-grid {
                grid-template-columns: 1fr;
            }
        }

        .auth-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 20px;
            padding: 32px;
            box-shadow: var(--shadow-sm);
        }

        .contact-box {
            background: #EEF2FF;
            border: 1px solid #C7D2FE;
            border-radius: 12px;
            padding: 24px;
            margin-top: 24px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 1.05rem;
            color: var(--navy);
            font-weight: 600;
        }

        .contact-item:last-child {
            margin-bottom: 0;
        }

        .contact-icon {
            width: 40px;
            height: 40px;
            background: #FFFFFF;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .status-timeline {
            position: relative;
            padding-left: 30px;
            margin-top: 32px;
        }

        .status-timeline::before {
            content: '';
            position: absolute;
            left: 11px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #E2E8F0;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 24px;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-dot {
            position: absolute;
            left: -34px;
            top: 0;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #E2E8F0;
            border: 4px solid #FFFFFF;
            box-shadow: 0 0 0 1px #E2E8F0;
        }

        .timeline-item.active .timeline-dot {
            background: var(--saffron);
            box-shadow: 0 0 0 2px var(--saffron);
        }

        .timeline-item.done .timeline-dot {
            background: #10B981;
            box-shadow: 0 0 0 2px #10B981;
        }

        .timeline-title {
            font-weight: 700;
            color: var(--navy);
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .timeline-desc {
            font-size: 0.85rem;
            color: #64748B;
            font-weight: 500;
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="dashboard.php" class="navbar-logo" style="text-decoration: none;">
                <span style="font-weight: 800; font-size: 1.5rem; color: var(--navy);">Serve<span style="color: var(--saffron);">Now</span></span>
            </a>
            <div class="navbar-actions">
                <a href="dashboard.php" class="btn btn-outline btn-sm">Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <main class="container section-pad fade-in" style="padding-top: 100px;">

        <div class="page-header mb-32" style="text-align: left;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
                <div>
                    <span style="background: rgba(245, 158, 11, 0.15); color: var(--saffron-dark); padding: 4px 12px; border-radius: 100px; font-size: 0.85rem; font-weight: 700; border: 1px solid rgba(245, 158, 11, 0.3);">
                        <?= htmlspecialchars($job['cat_name']) ?>
                    </span>
                    <h1 style="font-size: 2rem; margin-top: 12px;"><?= htmlspecialchars($job['title']) ?></h1>
                    <p class="text-muted" style="font-size: 1.1rem; font-weight: 500;">Job ID: #<?= str_pad($job['id'], 5, '0', STR_PAD_LEFT) ?></p>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.85rem; color: #64748B; font-weight: 700; text-transform: uppercase;">Agreed Amount</div>
                    <div style="font-size: 2rem; font-weight: 800; color: var(--navy);">₹<?= number_format($job['agreed_amount']) ?></div>
                </div>
            </div>
        </div>

        <div class="job-grid">
            <!-- Left Column: Details -->
            <div class="auth-card">
                <h3 style="font-size: 1.2rem; color: var(--navy); border-bottom: 1px solid #E2E8F0; padding-bottom: 12px; margin-bottom: 20px;">Customer & Location Details</h3>

                <p style="font-size: 0.95rem; color: var(--text-muted); font-weight: 500; margin-bottom: 16px;">
                    <strong>Scheduled For:</strong> <?= date('l, d M Y', strtotime($job['scheduled_date'])) ?> at <?= date('h:i A', strtotime($job['scheduled_start'])) ?>
                </p>

                <?php if (!empty($job['description'])): ?>
                    <div style="background: #F8FAFC; padding: 16px; border-radius: 8px; border-left: 4px solid var(--saffron); margin-bottom: 24px;">
                        <strong style="color: var(--navy); display: block; margin-bottom: 4px; font-size: 0.9rem;">Customer Notes:</strong>
                        <span style="color: #475569; font-size: 0.95rem;">"<?= nl2br(htmlspecialchars($job['description'])) ?>"</span>
                    </div>
                <?php endif; ?>

                <div class="contact-box">
                    <div class="contact-item">
                        <div class="contact-icon">👤</div>
                        <?= htmlspecialchars($job['customer_name']) ?>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">📞</div>
                        <a href="tel:<?= htmlspecialchars($job['customer_phone']) ?>" style="color: var(--primary); text-decoration: underline;"><?= htmlspecialchars($job['customer_phone']) ?></a>
                    </div>
                    <div class="contact-item" style="align-items: flex-start;">
                        <div class="contact-icon">📍</div>
                        <span style="line-height: 1.4;"><?= nl2br(htmlspecialchars($job['location'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Status Actions -->
            <div class="auth-card">
                <h3 style="font-size: 1.2rem; color: var(--navy); margin-bottom: 8px;">Job Progress</h3>
                <p style="font-size: 0.85rem; color: #64748B; margin-bottom: 24px;">Update your status so the customer stays informed.</p>

                <div class="status-timeline">
                    <div class="timeline-item done">
                        <div class="timeline-dot"></div>
                        <div class="timeline-title">Job Scheduled</div>
                        <div class="timeline-desc">You won the bid and the job is confirmed.</div>
                    </div>

                    <div class="timeline-item <?= ($job['status'] == 'provider_arrived' || $job['status'] == 'completion_pending' || $job['status'] == 'completed') ? 'done' : (($job['status'] == 'scheduled') ? 'active' : '') ?>">
                        <div class="timeline-dot"></div>
                        <div class="timeline-title">Provider Arrived</div>
                        <div class="timeline-desc">Mark when you reach the customer's location.</div>
                    </div>

                    <div class="timeline-item <?= ($job['status'] == 'completion_pending' || $job['status'] == 'completed') ? 'done' : (($job['status'] == 'provider_arrived') ? 'active' : '') ?>">
                        <div class="timeline-dot"></div>
                        <div class="timeline-title">Job Completed</div>
                        <div class="timeline-desc">Mark when the service is fully delivered.</div>
                    </div>
                </div>

                <div style="margin-top: 32px; border-top: 1px solid #E2E8F0; padding-top: 24px;">
                    <?php if ($job['status'] === 'scheduled'): ?>
                        <button class="btn btn-primary btn-full" onclick="updateJobStatus(<?= $job['id'] ?>, 'provider_arrived', this)">
                            📍 Mark as Arrived
                        </button>
                    <?php elseif ($job['status'] === 'provider_arrived'): ?>
                        <button class="btn btn-navy btn-full" onclick="updateJobStatus(<?= $job['id'] ?>, 'completion_pending', this)">
                            ✅ Mark Job as Completed
                        </button>
                    <?php elseif ($job['status'] === 'completion_pending'): ?>
                        <div style="text-align: center; background: #FFFBEB; padding: 16px; border-radius: 8px; border: 1px solid #FCD34D;">
                            <span style="font-size: 1.5rem; display: block; margin-bottom: 8px;">⏳</span>
                            <strong style="color: var(--saffron-dark);">Waiting for Customer</strong>
                            <p style="font-size: 0.85rem; color: #92400E; margin-top: 4px;">You marked this complete. Waiting for the customer to confirm and pay.</p>
                        </div>
                    <?php elseif ($job['status'] === 'completed'): ?>
                        <?php
                        // Check if provider has already reviewed this customer
                        $rev_stmt = $conn->prepare("SELECT id FROM reviews WHERE job_id = ? AND reviewer_role = 'provider'");
                        $rev_stmt->bind_param("i", $job_id);
                        $rev_stmt->execute();
                        $has_reviewed = $rev_stmt->get_result()->num_rows > 0;
                        $rev_stmt->close();
                        ?>
                        <div style="text-align: center; background: #ECFDF5; padding: 16px; border-radius: 8px; border: 1px solid #A7F3D0; margin-bottom: 16px;">
                            <span style="font-size: 1.5rem; display: block; margin-bottom: 8px;">🎉</span>
                            <strong style="color: #065F46;">Job Successfully Completed</strong>
                            <p style="font-size: 0.85rem; color: #047857; margin-top: 4px;">Great work! The customer has verified completion.</p>
                        </div>
                        <?php if (!$has_reviewed): ?>
                            <a href="review_customer.php?id=<?= $job['id'] ?>" class="btn btn-navy btn-full" style="background-color: #111827; color: white;">⭐ Rate the Customer</a>
                        <?php else: ?>
                            <button class="btn btn-outline btn-full" disabled style="opacity: 0.7; cursor: not-allowed;">Review Submitted</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        async function updateJobStatus(jobId, newStatus, btnEl) {
            const originalText = btnEl.innerText;
            btnEl.innerText = "Updating...";
            btnEl.disabled = true;

            const payload = {
                job_id: jobId,
                status: newStatus
            };
            const response = await apiCall('../api/update_job_status.php', payload, 'POST');

            if (response.success) {
                showToast("Status updated successfully!", "success");
                setTimeout(() => window.location.reload(), 1000);
            } else {
                showToast(response.error || "Failed to update status.", "error");
                btnEl.innerText = originalText;
                btnEl.disabled = false;
            }
        }
    </script>
</body>

</html>