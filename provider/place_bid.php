<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check
if (!isLoggedIn() || !isProvider()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$provider_id = $user['id'];
$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($request_id === 0) {
    redirectTo('provider/dashboard.php');
}

// 1. Fetch Request Details
$sql = "SELECT sr.*, c.name as cat_name, sub.name as sub_name, u.name as customer_name 
        FROM service_requests sr
        JOIN service_categories c ON sr.category_id = c.id
        JOIN service_subcategories sub ON sr.subcategory_id = sub.id
        JOIN users u ON sr.customer_id = u.id
        WHERE sr.id = ? AND sr.status = 'open'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    redirectTo('provider/dashboard.php');
}

$cust_id = $request['customer_id'];

// 2. NEW: Fetch Customer's Overall Rating from past providers
$rating_sql = "SELECT AVG(customer_cooperation) as avg_rating, COUNT(id) as total_reviews 
               FROM reviews 
               WHERE reviewed_id = ? AND reviewer_role = 'provider'";
$stmt = $conn->prepare($rating_sql);
$stmt->bind_param("i", $cust_id);
$stmt->execute();
$cust_rating_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$customer_rating = $cust_rating_data['avg_rating'] ? round($cust_rating_data['avg_rating'], 1) : 0;
$customer_reviews_count = $cust_rating_data['total_reviews'];

// 3. NEW: Check if this provider has worked with this customer before
$history_sql = "SELECT COUNT(id) as past_jobs 
                FROM jobs 
                WHERE provider_id = ? AND customer_id = ? AND status = 'completed'";
$stmt = $conn->prepare($history_sql);
$stmt->bind_param("ii", $provider_id, $cust_id);
$stmt->execute();
$past_jobs_count = $stmt->get_result()->fetch_assoc()['past_jobs'];
$stmt->close();

$worked_before = $past_jobs_count > 0;

// 4. Check if provider already bid on this
$check_sql = "SELECT id FROM bids WHERE request_id = ? AND provider_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $request_id, $provider_id);
$stmt->execute();
$already_bid = $stmt->get_result()->num_rows > 0;
$stmt->close();

// 5. Fetch Customer's Selected Options
$opt_sql = "SELECT g.group_label, o.label, o.icon_emoji 
            FROM request_selections rs
            JOIN service_option_groups g ON rs.group_id = g.id
            JOIN service_options o ON rs.selected_option_id = o.id
            WHERE rs.request_id = ?";
$stmt = $conn->prepare($opt_sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$selections = $stmt->get_result();
$stmt->close();

$first_name = htmlspecialchars(explode(' ', trim($user['name']))[0]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Place Bid - ServeNow</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #1a1f36;
            --navy-light: #2d3561;
            --saffron: #f59e0b;
            --saffron-dark: #d97706;
            --bg: #fafaf8;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text-primary: #111827;
            --text-secondary: #4b5563;
            --text-muted: #9ca3af;
            --font: 'Plus Jakarta Sans', system-ui, sans-serif;
            --radius-sm: 8px;
            --radius-xl: 24px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 12px 24px rgba(0, 0, 0, 0.08);
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font);
            background-color: var(--bg);
            color: var(--text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            padding-top: 70px;
        }

        a {
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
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
        }

        .navbar-logo span {
            color: var(--saffron);
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--navy);
            border-radius: var(--radius-sm);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .container {
            width: 100%;
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-pad {
            padding: 40px 0;
        }

        .page-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: clamp(1.8rem, 4vw, 2.2rem);
            font-weight: 800;
            color: var(--navy);
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: var(--text-secondary);
        }

        .bidding-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 32px;
            align-items: start;
        }

        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            padding: 32px 24px;
            box-shadow: var(--shadow-lg);
            text-align: left;
        }

        @media (min-width: 600px) {
            .auth-card {
                padding: 40px;
            }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 16px;
            border: 2px solid var(--border);
            border-radius: var(--radius-sm);
            font-family: var(--font);
            font-size: 1rem;
            color: var(--text-primary);
            background: var(--bg);
            transition: var(--transition);
            outline: none;
        }

        .form-control:focus {
            border-color: var(--navy);
            background: var(--surface);
            box-shadow: 0 0 0 4px rgba(26, 31, 54, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .bid-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .bid-prefix {
            position: absolute;
            left: 16px;
            font-weight: 800;
            color: var(--navy);
            font-size: 1.1rem;
        }

        .bid-suffix {
            position: absolute;
            right: 16px;
            font-weight: 700;
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 24px;
            border-radius: var(--radius-sm);
            font-size: 1rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary {
            background: var(--saffron);
            color: var(--navy);
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.2);
        }

        .btn-primary:hover {
            background: var(--saffron-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text-primary);
        }

        .btn-outline:hover {
            border-color: var(--navy);
            color: var(--navy);
            background: var(--bg);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .btn-full {
            width: 100%;
        }

        .summary-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-top: 24px;
        }

        .summary-title {
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 16px;
            font-size: 1.1rem;
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
        }

        .summary-item {
            font-size: 0.95rem;
            color: var(--text-secondary);
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .summary-item:last-child {
            margin-bottom: 0;
        }

        .summary-item span.label {
            font-weight: 600;
            color: var(--text-muted);
            flex: 1;
        }

        .summary-item span.value {
            font-weight: 700;
            color: var(--navy);
            text-align: right;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .fade-in {
            animation: fadeIn 0.4s ease forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 900px) {
            .bidding-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .auth-card {
                padding: 24px;
            }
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
                <a href="dashboard.php" class="btn btn-outline btn-sm">Cancel & Return</a>
            </div>
        </div>
    </nav>

    <main class="container section-pad fade-in">

        <div class="page-header">
            <h1>Review & Place Bid</h1>
            <p>Offer a competitive price to win this service request.</p>
        </div>

        <div class="bidding-grid">

            <div class="auth-card">
                <div style="display: flex; gap: 8px; margin-bottom: 16px; align-items: center; flex-wrap: wrap;">
                    <span style="background: rgba(245, 158, 11, 0.15); color: var(--saffron-dark); padding: 4px 12px; border-radius: 100px; font-size: 0.85rem; font-weight: 700; border: 1px solid rgba(245, 158, 11, 0.3);">
                        <?= htmlspecialchars($request['cat_name']) ?>
                    </span>

                    <?php if ($worked_before): ?>
                        <span style="background: #ECFDF5; color: #065F46; padding: 4px 12px; border-radius: 100px; font-size: 0.85rem; font-weight: 700; border: 1px solid #A7F3D0;">
                            🤝 You've worked together (<?= $past_jobs_count ?> times)
                        </span>
                    <?php endif; ?>
                </div>

                <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--navy); margin-bottom: 24px;">
                    <?= htmlspecialchars($request['title']) ?>
                </h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 1.5rem;">📍</div>
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Location</div>
                            <div style="font-weight: 700; color: var(--navy);"><?= htmlspecialchars($request['area']) ?></div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 1.5rem;">📅</div>
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Time Slot</div>
                            <div style="font-weight: 700; color: var(--navy);"><?= date('D, d M', strtotime($request['requested_date'])) ?>, <?= date('h:i A', strtotime($request['start_time'])) ?></div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; grid-column: 1 / -1; background: #F8FAFC; border: 1px solid var(--border); padding: 12px; border-radius: 12px; margin-top: 8px;">
                        <div style="font-size: 1.5rem; background: var(--surface); width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; border: 1px solid var(--border);">👤</div>
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Customer</span>
                                <span style="font-weight: 700; font-size: 0.9rem; color: var(--navy);"><?= htmlspecialchars(explode(' ', trim($request['customer_name']))[0]) ?></span>
                            </div>
                            <div style="font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-top: 2px;">
                                <?php if ($customer_reviews_count > 0): ?>
                                    <span style="color: var(--saffron-dark);">⭐ <?= $customer_rating ?></span> <span style="color: var(--text-muted);">out of 5 (<?= $customer_reviews_count ?> reviews)</span>
                                <?php else: ?>
                                    <span style="color: #10B981;">✨ New Customer</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($selections->num_rows > 0): ?>
                    <div class="summary-box">
                        <div class="summary-title">Customer Requirements</div>
                        <?php while ($opt = $selections->fetch_assoc()): ?>
                            <div class="summary-item">
                                <span class="label"><?= htmlspecialchars($opt['group_label']) ?>:</span>
                                <span class="value">
                                    <?php
                                    if (!empty($opt['icon_emoji']) && $opt['icon_emoji'] !== 'null') {
                                        echo "<span style='font-size: 1.2rem;'>" . htmlspecialchars($opt['icon_emoji']) . "</span>";
                                    }
                                    ?>
                                    <?= htmlspecialchars($opt['label']) ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($request['description'])): ?>
                    <div style="margin-top: 24px;">
                        <h4 style="font-size: 0.95rem; color: var(--navy); margin-bottom: 8px; font-weight: 700;">Customer Notes:</h4>
                        <p style="background: var(--bg); padding: 16px; border-radius: 8px; font-size: 0.95rem; color: var(--text-secondary); border-left: 4px solid var(--saffron);">
                            "<?= nl2br(htmlspecialchars($request['description'])) ?>"
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <?php if ($already_bid): ?>
                    <div class="auth-card" style="text-align: center;">
                        <div style="font-size: 3.5rem; margin-bottom: 16px;">✅</div>
                        <h2 style="font-size: 1.5rem; color: var(--navy); margin-bottom: 8px; font-weight: 800;">Bid Submitted</h2>
                        <p style="color: var(--text-muted); margin-bottom: 24px;">You have successfully placed a bid for this job. We will notify you if the customer accepts it.</p>
                        <a href="dashboard.php" class="btn btn-primary btn-full">Return to Dashboard</a>
                    </div>
                <?php else: ?>
                    <div class="auth-card">
                        <h2 style="font-size: 1.3rem; color: var(--navy); margin-bottom: 8px; font-weight: 800;">Submit Your Bid</h2>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px;">Offer a fair price and time estimate to win this job.</p>

                        <form id="bid-form" onsubmit="submitBid(event)">
                            <input type="hidden" id="request_id" value="<?= $request_id ?>">

                            <div class="form-group">
                                <label class="form-label">Your Price <span style="color: #ef4444;">*</span></label>
                                <div class="bid-input-group">
                                    <span class="bid-prefix">₹</span>
                                    <input type="number" id="amount" class="form-control" style="padding-left: 40px; font-weight: 700; font-size: 1.1rem;" required min="50" step="50" placeholder="e.g. 500">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Estimated Time Required <span style="color: #ef4444;">*</span></label>
                                <div class="bid-input-group">
                                    <input type="number" id="duration" class="form-control" style="padding-right: 60px; font-weight: 700; font-size: 1.1rem;" required min="15" step="15" placeholder="e.g. 60">
                                    <span class="bid-suffix">mins</span>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 32px;">
                                <label class="form-label">Message to Customer (Optional)</label>
                                <textarea id="message" class="form-control" placeholder="Why should they choose you? e.g. 'I can reach in 10 mins and have spare parts ready.'" style="font-weight: 500;"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-full" id="submit-btn">Place Bid</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        async function submitBid(e) {
            e.preventDefault();

            const btn = document.getElementById('submit-btn');
            btn.innerText = "Submitting...";
            btn.disabled = true;

            const payload = {
                request_id: document.getElementById('request_id').value,
                amount: document.getElementById('amount').value,
                duration: document.getElementById('duration').value,
                message: document.getElementById('message').value
            };

            const response = await apiCall('../api/submit_bid.php', payload, 'POST');

            if (response.success) {
                showToast("Bid submitted successfully!", "success");
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showToast(response.error || "Failed to submit bid.", "error");
                btn.innerText = "Place Bid";
                btn.disabled = false;
            }
        }
    </script>
</body>

</html>