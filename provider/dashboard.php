<?php

// Strict cache-busting headers to prevent stale data
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once '../config.php';
require_once '../functions.php';

if (!isLoggedIn() || !isProvider()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$provider_id = $user['id'];

// 1. Fetch Profile Stats
$stats_sql = "SELECT reputation_score, total_jobs_completed, total_earnings FROM provider_profiles WHERE user_id = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$profile_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Fetch Active Bids Count
$bids_sql = "SELECT COUNT(*) as active_bids FROM bids WHERE provider_id = ? AND status = 'pending'";
$stmt = $conn->prepare($bids_sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$active_bids = $stmt->get_result()->fetch_assoc()['active_bids'];
$stmt->close();

// 3. Fetch Upcoming Jobs
$jobs_sql = "SELECT j.id, sr.title, u.name as customer_name, sr.area, j.scheduled_date, j.scheduled_start, j.agreed_amount 
             FROM jobs j
             JOIN service_requests sr ON j.request_id = sr.id
             JOIN users u ON j.customer_id = u.id
             WHERE j.provider_id = ? AND j.status IN ('scheduled', 'provider_arrived', 'in_progress', 'completion_pending')
             ORDER BY j.scheduled_date ASC, j.scheduled_start ASC LIMIT 4";
$stmt = $conn->prepare($jobs_sql);
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$upcoming_jobs = $stmt->get_result();
$stmt->close();

// 4. Fetch New Requests (FIX: Strictly exclude requests the provider has ALREADY bid on)
$req_sql = "SELECT sr.id, sr.title, sr.area, sr.requested_date, sr.start_time, sr.end_time, sr.posted_at 
            FROM service_requests sr
            JOIN provider_services ps ON sr.category_id = ps.category_id
            WHERE ps.provider_id = ? 
            AND sr.status = 'open' 
            AND sr.area = ?
            AND sr.id NOT IN (SELECT request_id FROM bids WHERE provider_id = ?)
            ORDER BY sr.posted_at DESC LIMIT 5";
$stmt = $conn->prepare($req_sql);
// Bind: i (provider_id), s (area), i (provider_id for the subquery)
$stmt->bind_param("isi", $provider_id, $user['area'], $provider_id);
$stmt->execute();
$new_requests = $stmt->get_result();
$stmt->close();

$first_name = htmlspecialchars(explode(' ', trim($user['name']))[0]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Provider Dashboard - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #F8FAFC;
        }

        /* Notification UI */
        .notif-wrapper {
            position: relative;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #F1F5F9;
            transition: background 0.2s;
        }

        .notif-wrapper:hover {
            background: #E2E8F0;
        }

        .notif-bell {
            font-size: 1.3rem;
        }

        .notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #EF4444;
            color: white;
            font-size: 0.65rem;
            font-weight: 800;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 4px rgba(239, 68, 68, 0.3);
        }

        .badge-new-lead {
            background: #FEF2F2;
            color: #EF4444;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 4px 8px;
            border-radius: 6px;
            margin-left: 8px;
            border: 1px solid #FCA5A5;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: pulseRed 2s infinite;
            display: inline-block;
            vertical-align: middle;
        }

        @keyframes pulseRed {
            0% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        .stats-grid {
            display: grid;
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.03);
            border-color: #CBD5E1;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .icon-navy {
            background: #F1F5F9;
            color: var(--navy);
        }

        .icon-saffron {
            background: #FFFBEB;
            color: var(--saffron);
        }

        .icon-green {
            background: #ECFDF5;
            color: #10B981;
        }

        .icon-blue {
            background: #EFF6FF;
            color: #3B82F6;
        }

        .stat-details {
            flex: 1;
        }

        .stat-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748B;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--navy);
            line-height: 1.2;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 20px;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 12px;
        }

        .section-header h2 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--navy);
            margin: 0;
        }

        .section-link {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--navy);
            transition: color 0.2s;
        }

        .section-link:hover {
            color: var(--saffron);
        }

        .list-row {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .list-row:hover {
            border-color: var(--saffron);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.08);
            transform: translateX(4px);
        }

        .row-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
        }

        .row-meta {
            font-size: 0.85rem;
            color: #64748B;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .row-price {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 8px;
            text-align: right;
        }

        .empty-state-box {
            padding: 40px 20px;
            text-align: center;
            background: #FFFFFF;
            border: 1px dashed #CBD5E1;
            border-radius: 12px;
            color: #64748B;
            font-size: 0.95rem;
            font-weight: 500;
        }

        @media (min-width: 769px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 900px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .stat-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }

            .stat-value {
                font-size: 1.2rem;
            }

            .hide-mobile {
                display: none !important;
            }

            .navbar-user {
                display: none !important;
            }

            .list-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .list-row .row-action {
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .row-price {
                margin-bottom: 0;
            }

            .navbar-inner {
                padding: 0 16px;
            }

            .navbar-actions {
                gap: 12px;
            }
        }
    </style>
</head>

<body class="page-body">

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="dashboard.php" class="navbar-logo" style="text-decoration: none;">
                <span style="font-weight: 800; font-size: 1.5rem; color: var(--navy);">Serve<span style="color: var(--saffron);">Now</span></span>
                <span class="hide-mobile" style="font-size: 0.75rem; background: var(--navy); color: white; padding: 4px 8px; border-radius: 6px; margin-left: 8px; font-weight: 700;">Provider</span>
            </a>
            <div class="navbar-actions">
                <div class="notif-wrapper" onclick="clearNotifications()">
                    <div class="notif-bell">🔔</div>
                    <span id="notif-badge" class="notif-badge" style="display: none;">0</span>
                </div>
                <div class="navbar-user hide-mobile">
                    <div class="navbar-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <span><?= $first_name ?></span>
                </div>
                <a href="../auth/logout.php" class="btn btn-ghost" style="color: #EF4444; font-weight: 700; padding: 6px 12px;">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container section-pad">

        <div class="page-header mb-32">
            <h1>Welcome back, <?= $first_name ?></h1>
            <p style="color: #64748B; font-weight: 500;">Here is your business overview for today.</p>
        </div>

        <div class="stats-grid" id="stats-grid-container">
            <div class="stat-card">
                <div class="stat-icon icon-saffron">💰</div>
                <div class="stat-details">
                    <div class="stat-label">Earnings</div>
                    <div class="stat-value">₹<?= number_format($profile_stats['total_earnings']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-blue">🛠️</div>
                <div class="stat-details">
                    <div class="stat-label">Jobs Done</div>
                    <div class="stat-value"><?= $profile_stats['total_jobs_completed'] ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-navy">📋</div>
                <div class="stat-details">
                    <div class="stat-label">Active Bids</div>
                    <div class="stat-value"><?= $active_bids ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-green">⭐</div>
                <div class="stat-details">
                    <div class="stat-label">Reputation</div>
                    <div class="stat-value"><?= number_format($profile_stats['reputation_score'], 1) ?></div>
                </div>
            </div>
        </div>

        <div class="content-grid">

            <!-- Column 1: New Requests -->
            <div>
                <div class="section-header">
                    <h2>Available Requests</h2>
                    <a href="browse_requests.php" class="section-link">View All &rarr;</a>
                </div>

                <div id="requests-list-container">
                    <?php if ($new_requests->num_rows > 0): ?>
                        <?php while ($req = $new_requests->fetch_assoc()): ?>
                            <!-- FIX: Added data-id to strictly track unique requests in JS -->
                            <div class="list-row req-item" data-id="<?= $req['id'] ?>">
                                <div>
                                    <div class="row-title">
                                        <?= htmlspecialchars($req['title']) ?>
                                        <?php
                                        // Only display 'New Lead' if it was posted recently
                                        $posted_time = strtotime($req['posted_at']);
                                        if ($posted_time > strtotime('-12 hours')):
                                        ?>
                                            <span class="badge-new-lead">New Lead</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="row-meta">
                                        <span>📍 <?= htmlspecialchars($req['area']) ?></span>
                                        <span style="color: #CBD5E1;">|</span>
                                        <span>📅 <?= date('M d, H:i', strtotime($req['requested_date'] . ' ' . $req['start_time'])) ?></span>
                                    </div>
                                </div>
                                <div class="row-action">
                                    <a href="place_bid.php?id=<?= $req['id'] ?>" class="btn btn-outline btn-sm">Place Bid</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state-box">
                            No new requests in your area right now. We'll alert you when one arrives.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Column 2: Upcoming Jobs -->
            <div>
                <div class="section-header">
                    <h2>Upcoming Schedule</h2>
                </div>
                <div id="schedule-list-container">
                    <?php if ($upcoming_jobs->num_rows > 0): ?>
                        <?php while ($job = $upcoming_jobs->fetch_assoc()): ?>
                            <div class="list-row">
                                <div>
                                    <div class="row-title"><?= htmlspecialchars($job['title']) ?></div>
                                    <div class="row-meta">
                                        <span>👤 <?= htmlspecialchars($job['customer_name']) ?></span>
                                        <span style="color: #CBD5E1;">|</span>
                                        <span>📅 <?= date('M d', strtotime($job['scheduled_date'])) ?></span>
                                    </div>
                                </div>
                                <div class="row-action">
                                    <div class="row-price">₹<?= number_format($job['agreed_amount']) ?></div>
                                    <a href="manage_job.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state-box">
                            Your schedule is currently clear. Start bidding to fill your calendar!
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </main>

    <script src="../assets/js/main.js"></script>

    <!-- REAL-TIME SILENT POLLING & NOTIFICATION SYSTEM -->
    <script>
        // FIX: Track exact unique IDs of leads currently on screen, not just the count!
        let knownLeadIds = new Set(
            Array.from(document.querySelectorAll('#requests-list-container .req-item'))
            .map(el => el.dataset.id)
        );
        let unreadCount = 0;

        function clearNotifications() {
            unreadCount = 0;
            const badge = document.getElementById('notif-badge');
            badge.style.display = 'none';
            badge.innerText = '0';
        }

        function silentRefreshDashboard() {
            const fetchUrl = new URL(window.location.href);
            fetchUrl.searchParams.set('_t', new Date().getTime());

            fetch(fetchUrl.toString(), {
                    cache: 'no-store'
                })
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    const newStats = doc.getElementById('stats-grid-container');
                    const newRequests = doc.getElementById('requests-list-container');
                    const newSchedule = doc.getElementById('schedule-list-container');

                    if (newStats && newRequests && newSchedule) {
                        // Check for strictly NEW unique IDs
                        const newLeadElements = newRequests.querySelectorAll('.req-item');
                        let newLeadsAdded = 0;

                        newLeadElements.forEach(el => {
                            if (!knownLeadIds.has(el.dataset.id)) {
                                newLeadsAdded++;
                                knownLeadIds.add(el.dataset.id); // Register the new ID
                            }
                        });

                        // Trigger notifications if brand new leads arrived
                        if (newLeadsAdded > 0) {
                            unreadCount += newLeadsAdded;

                            const badge = document.getElementById('notif-badge');
                            badge.style.display = 'flex';
                            badge.innerText = unreadCount;

                            if (typeof showToast === 'function') {
                                showToast(`🔔 ${newLeadsAdded} new service request(s) available!`, "success");
                            }
                        }

                        // Update the DOM seamlessly
                        document.getElementById('stats-grid-container').innerHTML = newStats.innerHTML;
                        document.getElementById('requests-list-container').innerHTML = newRequests.innerHTML;
                        document.getElementById('schedule-list-container').innerHTML = newSchedule.innerHTML;
                    }
                })
                .catch(err => console.log('Polling paused...'));
        }

        // Poll every 10 seconds
        setInterval(silentRefreshDashboard, 10000);
    </script>
</body>

</html>