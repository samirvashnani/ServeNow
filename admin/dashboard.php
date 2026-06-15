<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check: Strictly Admin Only
if (!isLoggedIn() || !isAdmin()) {
    redirectTo('auth/login.php');
}

$user = getUser();

// 1. High-Level Platform Metrics
$stats = [
    'customers' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='customer'")->fetch_assoc()['c'],
    'providers' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='provider'")->fetch_assoc()['c'],
    'completed_jobs' => $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='completed'")->fetch_assoc()['c'],
    'total_volume' => $conn->query("SELECT SUM(agreed_amount) as v FROM jobs WHERE status='completed'")->fetch_assoc()['v'] ?? 0
];

// 2. Fetch Recent Users (Last 5)
$recent_users_sql = "SELECT id, name, email, role, is_active FROM users ORDER BY id DESC LIMIT 5";
$recent_users = $conn->query($recent_users_sql);

// 3. Fetch Recent Jobs (Last 5)
$recent_jobs_sql = "SELECT j.id, sr.title, c.name as customer_name, p.name as provider_name, j.status, j.agreed_amount 
                    FROM jobs j
                    JOIN service_requests sr ON j.request_id = sr.id
                    JOIN users c ON j.customer_id = c.id
                    JOIN users p ON j.provider_id = p.id
                    ORDER BY j.id DESC LIMIT 5";
$recent_jobs = $conn->query($recent_jobs_sql);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Dashboard - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background-color: #F8FAFC;
        }

        .dashboard-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            padding-top: 100px;
        }

        /* Modern Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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
            box-shadow: var(--shadow-sm);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .icon-purple {
            background: #EEF2FF;
            color: #4F46E5;
        }

        .icon-saffron {
            background: #FFFBEB;
            color: #F59E0B;
        }

        .icon-green {
            background: #ECFDF5;
            color: #10B981;
        }

        .icon-blue {
            background: #EFF6FF;
            color: #3B82F6;
        }

        .stat-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #111827;
            line-height: 1.1;
        }

        /* Data Tables */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
        }

        @media (max-width: 900px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .data-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-sm);
        }

        .data-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #F1F5F9;
            padding-bottom: 12px;
        }

        .data-card-header h2 {
            font-size: 1.2rem;
            font-weight: 800;
            color: #111827;
            margin: 0;
        }

        .list-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #F1F5F9;
        }

        .list-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .badge {
            font-size: 0.7rem;
            font-weight: 800;
            padding: 4px 8px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .badge-provider {
            background: #FFFBEB;
            color: #D97706;
            border: 1px solid #FDE68A;
        }

        .badge-customer {
            background: #EFF6FF;
            color: #2563EB;
            border: 1px solid #BFDBFE;
        }

        .badge-admin {
            background: #F3F4F6;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 6px;
        }

        .status-active {
            background: #10B981;
        }

        .status-inactive {
            background: #EF4444;
        }
    </style>
</head>

<body class="page-body">

    <nav class="navbar" style="position: fixed; top: 0; left: 0; right: 0; height: 70px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid #E5E7EB; z-index: 100;">
        <div style="width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; height: 100%; display: flex; justify-content: space-between; align-items: center;">
            <a href="dashboard.php" style="text-decoration: none; font-size: 1.5rem; font-weight: 800; color: #111827;">
                Serve<span style="color: #F59E0B;">Now</span>
                <span style="font-size: 0.75rem; background: #111827; color: white; padding: 4px 8px; border-radius: 6px; margin-left: 8px; font-weight: 700; vertical-align: middle;">ADMIN</span>
            </a>
            <div style="display: flex; align-items: center; gap: 16px;">
                <span style="font-weight: 600; color: #111827;">System Admin</span>
                <a href="../auth/logout.php" style="color: #ef4444; font-weight: 700; text-decoration: none; padding: 6px 12px; border: 1px solid #fca5a5; border-radius: 8px;">Logout</a>
            </div>
        </div>
    </nav>

    <main class="dashboard-container">

        <div style="margin-bottom: 32px;">
            <h1 style="font-size: 2rem; color: #111827; font-weight: 800;">Platform Overview</h1>
            <p style="color: #6B7280; font-weight: 500; font-size: 1.05rem;">Monitor marketplace health and active transactions.</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon icon-blue">👥</div>
                <div>
                    <div class="stat-label">Total Customers</div>
                    <div class="stat-value"><?= number_format($stats['customers']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-saffron">👷</div>
                <div>
                    <div class="stat-label">Verified Providers</div>
                    <div class="stat-value"><?= number_format($stats['providers']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-purple">✅</div>
                <div>
                    <div class="stat-label">Completed Jobs</div>
                    <div class="stat-value"><?= number_format($stats['completed_jobs']) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-green">💰</div>
                <div>
                    <div class="stat-label">Total Market Volume</div>
                    <div class="stat-value">₹<?= number_format($stats['total_volume']) ?></div>
                </div>
            </div>
        </div>

        <div class="content-grid">
            <!-- Recent Users -->
            <div class="data-card">
                <div class="data-card-header">
                    <h2>Recent Users</h2>
                </div>
                <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                    <?php while ($u = $recent_users->fetch_assoc()): ?>
                        <div class="list-row">
                            <div>
                                <div style="font-weight: 700; color: #111827; font-size: 1rem; margin-bottom: 2px;">
                                    <?= htmlspecialchars($u['name']) ?>
                                    <span class="badge badge-<?= $u['role'] ?>" style="margin-left: 8px;"><?= $u['role'] ?></span>
                                </div>
                                <div style="font-size: 0.85rem; color: #64748B; font-weight: 500;"><?= htmlspecialchars($u['email']) ?></div>
                            </div>
                            <div style="font-size: 0.85rem; font-weight: 600; color: #475569;">
                                <?php if ($u['is_active']): ?>
                                    <span class="status-dot status-active"></span> Verified
                                <?php else: ?>
                                    <span class="status-dot status-inactive"></span> Pending
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #64748B; text-align: center; padding: 20px 0;">No users found.</p>
                <?php endif; ?>
            </div>

            <!-- Recent Jobs -->
            <div class="data-card">
                <div class="data-card-header">
                    <h2>Latest Transactions</h2>
                </div>
                <?php if ($recent_jobs && $recent_jobs->num_rows > 0): ?>
                    <?php while ($job = $recent_jobs->fetch_assoc()): ?>
                        <div class="list-row">
                            <div>
                                <div style="font-weight: 700; color: #111827; font-size: 1rem; margin-bottom: 2px;">
                                    <?= htmlspecialchars($job['title']) ?>
                                </div>
                                <div style="font-size: 0.85rem; color: #64748B; font-weight: 500;">
                                    <?= htmlspecialchars(explode(' ', trim($job['customer_name']))[0]) ?> &rarr; <?= htmlspecialchars(explode(' ', trim($job['provider_name']))[0]) ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 800; color: #10B981; font-size: 1.1rem;">₹<?= number_format($job['agreed_amount']) ?></div>
                                <div style="font-size: 0.75rem; font-weight: 700; color: #64748B; text-transform: uppercase;"><?= str_replace('_', ' ', $job['status']) ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #64748B; text-align: center; padding: 20px 0;">No transactions found.</p>
                <?php endif; ?>
            </div>
        </div>

    </main>
</body>

</html>