<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check
if (!isLoggedIn() || !isCustomer()) {
    redirectTo('auth/login.php');
}

$user = getUser();
$request_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($request_id === 0) {
    redirectTo('customer/dashboard.php');
}

// Verify this request belongs to the logged-in customer
$stmt = $conn->prepare("SELECT title, area, requested_date, start_time, end_time, status FROM service_requests WHERE id = ? AND customer_id = ?");
$stmt->bind_param("ii", $request_id, $user['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    redirectTo('customer/dashboard.php');
}

$requestData = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>View Bids - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="page-body">

    <nav class="navbar">
        <div class="navbar-inner">
            <a href="dashboard.php" class="navbar-logo" style="text-decoration: none;">
                <span style="font-weight: 800; font-size: 1.5rem; color: var(--navy);">Serve<span style="color: var(--saffron);">Now</span></span>
            </a>
            <div class="navbar-actions">
                <a href="dashboard.php" class="btn btn-outline btn-sm">&larr; Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <main class="container-sm section-pad">

        <div class="page-header mb-24">
            <h1 style="font-size: 1.6rem; color: var(--navy);"><?= htmlspecialchars($requestData['title']) ?></h1>
            <p class="text-muted" style="margin-top: 8px; font-weight: 500;">
                📍 <?= htmlspecialchars($requestData['area']) ?> &nbsp;|&nbsp;
                📅 <?= date('d M Y', strtotime($requestData['requested_date'])) ?> &nbsp;|&nbsp;
                🕓 <?= date('h:i A', strtotime($requestData['start_time'])) ?> - <?= date('h:i A', strtotime($requestData['end_time'])) ?>
            </p>
        </div>

        <?php if ($requestData['status'] !== 'open'): ?>
            <div class="status-banner banner-success mb-24 fade-in" style="background: #ECFDF5; border-left: 4px solid #10B981; padding: 16px; border-radius: 8px;">
                <div style="display: flex; gap: 12px; align-items: flex-start;">
                    <div style="font-size: 1.5rem;">✅</div>
                    <div>
                        <div style="font-weight: 700; color: #065F46;">Job Assigned</div>
                        <div style="color: #047857; font-size: 0.9rem; margin-top: 4px;">You have already accepted a bid for this request.</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="bids-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--border-color); padding-bottom: 12px; margin-bottom: 24px;">
            <div class="bids-count" id="bids-count-text" style="font-size: 1.1rem; color: var(--navy);">Looking for bids...</div>
            <div class="market-avg hidden" id="market-avg-container" style="font-size: 0.9rem; font-weight: 600; color: var(--text-muted); background: #F1F5F9; padding: 4px 12px; border-radius: 100px;">
                Market Avg: <span id="market-avg-price" style="color: var(--navy);">₹--</span>
            </div>
        </div>

        <div id="bids-container">
            <!-- Bids will be injected here via AJAX -->
            <div style="text-align: center; padding: 40px; background: #fff; border-radius: 12px; border: 1px solid var(--border-color);">
                <div class="spinner" style="margin: 0 auto; border-top-color: var(--saffron);"></div>
                <p class="text-muted mt-16">Waiting for providers to bid...</p>
            </div>
        </div>

    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        const requestId = <?= $request_id ?>;
        const requestStatus = '<?= $requestData['status'] ?>';

        async function fetchBids() {
            try {
                const response = await fetch(`../api/get_bids.php?request_id=${requestId}`);
                const data = await response.json();

                if (!data.success) {
                    console.error("Error fetching bids:", data.error);
                    return;
                }

                const container = document.getElementById('bids-container');
                const countText = document.getElementById('bids-count-text');
                const avgContainer = document.getElementById('market-avg-container');

                if (data.bids.length === 0) {
                    countText.innerText = "0 bids received yet";
                    container.innerHTML = `
                        <div class="empty-state" style="padding: 40px 20px; text-align: center; background: #FFFFFF; border: 1px dashed #CBD5E1; border-radius: 12px;">
                            <div style="font-size: 2.5rem; margin-bottom: 12px;">⏳</div>
                            <div style="font-weight: 700; color: var(--navy); font-size: 1.1rem;">Waiting for Bids</div>
                            <div style="color: #64748B; font-size: 0.95rem; margin-top: 8px;">Providers in your area have been notified. Please check back in a few minutes.</div>
                        </div>`;
                    return;
                }

                countText.innerHTML = `<strong style="font-weight: 800;">${data.bids.length} providers</strong> have bid on your request`;
                if (data.market_avg > 0) {
                    avgContainer.classList.remove('hidden');
                    document.getElementById('market-avg-price').innerText = `₹${data.market_avg}`;
                }

                let html = '';
                data.bids.forEach(bid => {
                    const initial = bid.provider_name.charAt(0).toUpperCase();
                    let badgeHtml = '';
                    let actionBtnHtml = '';

                    if (bid.status === 'accepted') {
                        badgeHtml = '<span style="background: #ECFDF5; color: #10B981; font-size: 0.7rem; font-weight: 800; padding: 2px 8px; border-radius: 4px; margin-left: 8px; border: 1px solid #A7F3D0; text-transform: uppercase;">Winning Bid</span>';
                    } else if (requestStatus === 'open') {
                        // FIX: Activated the Accept Bid button
                        actionBtnHtml = `<button class="btn btn-primary" style="width: 100%;" onclick="acceptBid(${bid.id}, this)">✅ Accept This Bid</button>`;
                    }

                    html += `
                        <div class="bid-card fade-in" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 24px; margin-bottom: 20px; transition: transform 0.2s, box-shadow 0.2s;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; border-bottom: 1px solid #F1F5F9; padding-bottom: 16px;">
                                <div style="display: flex; align-items: center; gap: 16px;">
                                    <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--navy); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 700;">${initial}</div>
                                    <div>
                                        <div style="font-weight: 800; font-size: 1.1rem; color: var(--navy);">${bid.provider_name} ${badgeHtml}</div>
                                        <div style="font-size: 0.85rem; color: #64748B; font-weight: 500;">⭐ ${bid.reputation_score} • ${bid.total_jobs_completed} jobs done</div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 1.4rem; font-weight: 800; color: var(--navy);">₹${bid.amount}</div>
                                    <div style="font-size: 0.8rem; color: #64748B; font-weight: 600;">Est: ${bid.estimated_duration_mins} mins</div>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px; background: #F8FAFC; padding: 12px; border-radius: 8px;">
                                <div style="text-align: center;">
                                    <div style="font-size: 0.75rem; color: #64748B; font-weight: 700; text-transform: uppercase;">Punctual</div>
                                    <div style="font-weight: 800; color: ${bid.punctuality_rate > 90 ? '#10B981' : 'var(--saffron)'};">${bid.punctuality_rate}%</div>
                                </div>
                                <div style="text-align: center; border-left: 1px solid #E2E8F0; border-right: 1px solid #E2E8F0;">
                                    <div style="font-size: 0.75rem; color: #64748B; font-weight: 700; text-transform: uppercase;">Honest Price</div>
                                    <div style="font-weight: 800; color: ${bid.price_honesty_rate > 90 ? '#10B981' : 'var(--saffron)'};">${bid.price_honesty_rate}%</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="font-size: 0.75rem; color: #64748B; font-weight: 700; text-transform: uppercase;">Rehired</div>
                                    <div style="font-weight: 800; color: var(--navy);">${bid.rehire_rate}%</div>
                                </div>
                            </div>

                            ${bid.message ? `<div style="background: #FFFBEB; padding: 12px 16px; border-radius: 8px; border-left: 4px solid var(--saffron); font-size: 0.9rem; color: #475569; font-weight: 500; font-style: italic; margin-bottom: 20px;">"${bid.message}"</div>` : ''}
                            
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="font-size: 0.8rem; color: #94A3B8; font-weight: 500;">Bid placed ${timeAgo(bid.created_at || new Date().toISOString())}</div>
                                <div style="width: 200px;">${actionBtnHtml}</div>
                            </div>
                        </div>
                    `;
                });

                if (container.innerHTML !== html) {
                    container.innerHTML = html;
                }

            } catch (error) {
                console.error("Failed to poll bids:", error);
            }
        }

        // NEW LOGIC: Accept Bid Integration
        async function acceptBid(bidId, btnElement) {
            btnElement.innerText = "Accepting...";
            btnElement.disabled = true;

            const payload = {
                bid_id: bidId
            };
            const response = await apiCall('../api/accept_bid.php', payload, 'POST');

            if (response.success) {
                showToast("Bid accepted! Job is now scheduled.", "success");
                // Stop the auto-polling since the job is closed
                clearInterval(pollingInterval);

                setTimeout(() => {
                    // Reload page to show the green "Job Assigned" success state
                    window.location.reload();
                }, 1500);
            } else {
                showToast(response.error || "Failed to accept bid.", "error");
                btnElement.innerText = "✅ Accept This Bid";
                btnElement.disabled = false;
            }
        }

        fetchBids();
        let pollingInterval;
        if (requestStatus === 'open') {
            pollingInterval = setInterval(fetchBids, 10000);
        }
    </script>
</body>

</html>