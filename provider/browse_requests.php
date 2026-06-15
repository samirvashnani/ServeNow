<?php


require_once '../config.php';
require_once '../functions.php';

if (!isLoggedIn() || !isProvider()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$provider_id = $user['id'];

// Fetch All New Requests (excluding ones already bid on)
$req_sql = "SELECT sr.id, sr.title, sr.area, sr.requested_date, sr.start_time, sr.end_time, sr.posted_at, c.name as cat_name 
            FROM service_requests sr
            JOIN service_categories c ON sr.category_id = c.id
            JOIN provider_services ps ON sr.category_id = ps.category_id
            WHERE ps.provider_id = ? 
            AND sr.status = 'open' 
            AND sr.area = ?
            AND sr.id NOT IN (SELECT request_id FROM bids WHERE provider_id = ?)
            ORDER BY sr.posted_at DESC LIMIT 50";
$stmt = $conn->prepare($req_sql);
$stmt->bind_param("isi", $provider_id, $user['area'], $provider_id);
$stmt->execute();
$requests = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Browse Requests - ServeNow</title>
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

        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }

        .request-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 24px;
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .request-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            border-color: var(--saffron);
        }

        .badge-new-lead {
            background: #FEF2F2;
            color: #EF4444;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #FCA5A5;
            text-transform: uppercase;
            animation: pulseRed 2s infinite;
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
    </style>
</head>

<body>

    <nav class="navbar" style="position: fixed; top: 0; left: 0; right: 0; height: 70px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid #E5E7EB; z-index: 100;">
        <div style="width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; height: 100%; display: flex; justify-content: space-between; align-items: center;">
            <a href="dashboard.php" style="text-decoration: none; font-size: 1.5rem; font-weight: 800; color: #111827;">Serve<span style="color: #F59E0B;">Now</span></a>
            <div style="display: flex; align-items: center; gap: 16px;">
                <a href="dashboard.php" class="btn btn-outline btn-sm">Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <main class="dashboard-container fade-in">
        <div style="margin-bottom: 40px;">
            <h1 style="font-size: 2rem; color: #111827; font-weight: 800;">Available Service Requests</h1>
            <p style="color: #6B7280; font-weight: 500; font-size: 1.1rem;">Browse open jobs in <?= htmlspecialchars($user['area']) ?> matching your skills.</p>
        </div>

        <?php if ($requests->num_rows > 0): ?>
            <div class="requests-grid">
                <?php while ($req = $requests->fetch_assoc()): ?>
                    <div class="request-card">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                <span style="background: #FFFBEB; color: #D97706; border: 1px solid #FDE68A; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 100px;">
                                    <?= htmlspecialchars($req['cat_name']) ?>
                                </span>
                                <?php if (strtotime($req['posted_at']) > strtotime('-12 hours')): ?>
                                    <span class="badge-new-lead">New Lead</span>
                                <?php endif; ?>
                            </div>
                            <h3 style="font-size: 1.25rem; color: #111827; font-weight: 800; margin-bottom: 8px; line-height: 1.3;"><?= htmlspecialchars($req['title']) ?></h3>
                            <p style="color: #64748B; font-size: 0.95rem; font-weight: 600; margin-bottom: 24px; display: flex; flex-direction: column; gap: 6px;">
                                <span>📍 <?= htmlspecialchars($req['area']) ?></span>
                                <span>📅 <?= date('D, d M Y', strtotime($req['requested_date'])) ?> &nbsp;•&nbsp; 🕓 <?= date('h:i A', strtotime($req['start_time'])) ?></span>
                            </p>
                        </div>
                        <a href="place_bid.php?id=<?= $req['id'] ?>" class="btn btn-primary" style="width: 100%; padding: 12px;">Review & Place Bid</a>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="padding: 50px 20px; text-align: center; background: #fff; border: 2px dashed #E5E7EB; border-radius: 16px;">
                <div style="font-size: 3rem; margin-bottom: 16px;">🔍</div>
                <h3 style="color: #111827; font-size: 1.3rem; margin-bottom: 8px; font-weight: 800;">No Requests Found</h3>
                <p style="color: #6B7280; font-size: 1rem; font-weight: 500;">You've either bid on all available jobs or the market is quiet. Check back soon!</p>
                <a href="dashboard.php" class="btn btn-outline" style="margin-top: 16px;">Return to Dashboard</a>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>