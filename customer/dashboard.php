<?php


require_once '../config.php';
require_once '../functions.php';

// Security Check
if (!isLoggedIn() || !isCustomer()) {
    redirectTo('auth/login.php');
}

$user = getUser();

// Fetch categories for the "Book another service" grid
$cat_query = "SELECT id, name, icon_emoji FROM service_categories WHERE is_active = 1 ORDER BY display_order ASC";
$categories = $conn->query($cat_query);

// SQL Query to JOIN the `jobs` table directly. 
$req_sql = "SELECT sr.*, c.name as cat_name, 
            (SELECT COUNT(*) FROM bids WHERE request_id = sr.id) as bid_count,
            j.id as job_id, j.status as job_status
            FROM service_requests sr
            JOIN service_categories c ON sr.category_id = c.id
            LEFT JOIN jobs j ON sr.id = j.request_id
            WHERE sr.customer_id = ? 
            ORDER BY sr.posted_at DESC";

$stmt = $conn->prepare($req_sql);
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$requests = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Customer Dashboard - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* Container to constrain width on ultra-wide PC screens */
        .dashboard-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            padding-top: 100px;
        }

        /* Grid Layouts for PC */
        .requests-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
        }

        /* Request Card Hover */
        .request-card {
            background: #fff;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 24px;
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .request-card:hover {
            border-color: #C7D2FE;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.04);
            transform: translateY(-2px);
        }

        /* In-Dashboard Booking Modal Styles */
        .wizard-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(17, 24, 39, 0.7);
            z-index: 2000;
            display: none;
            justify-content: center;
            align-items: flex-end;
            backdrop-filter: blur(4px);
        }

        .wizard-overlay.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        .wizard-modal {
            background: #fff;
            width: 100%;
            max-width: 600px;
            height: 85vh;
            border-radius: 24px 24px 0 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transform: translateY(100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.2);
        }

        .wizard-overlay.active .wizard-modal {
            transform: translateY(0);
        }

        .wizard-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
        }

        .wizard-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            background: #f8fafc;
        }

        .wizard-footer {
            padding: 20px;
            border-top: 1px solid var(--border-color);
            background: #fff;
        }

        .subcat-card,
        .option-card {
            background: #fff;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .subcat-card:hover,
        .option-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .option-card.selected {
            border-color: var(--primary);
            background: #EEF2FF;
        }

        .option-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .close-btn {
            background: #f1f5f9;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 1.2rem;
            cursor: pointer;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .close-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        @media (min-width: 768px) {
            .wizard-overlay {
                align-items: center;
            }

            .wizard-modal {
                height: 80vh;
                border-radius: 24px;
                max-height: 700px;
            }
        }

        @media (max-width: 480px) {
            .option-cards-grid {
                grid-template-columns: 1fr;
            }

            .requests-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animation for Review Button */
        @keyframes pulseSaffron {
            0% {
                box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.4);
            }

            70% {
                box-shadow: 0 0 0 6px rgba(245, 158, 11, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(245, 158, 11, 0);
            }
        }

        .btn-review {
            background-color: #F59E0B;
            color: #111827;
            border: none;
            animation: pulseSaffron 2s infinite;
            font-weight: 700;
            display: inline-block;
            text-align: center;
        }

        .btn-review:hover {
            background-color: #D97706;
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>

<body class="page-body">

    <nav class="navbar" style="position: fixed; top: 0; left: 0; right: 0; height: 70px; background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-bottom: 1px solid #E5E7EB; z-index: 100;">
        <div style="width: 100%; max-width: 1200px; margin: 0 auto; padding: 0 20px; height: 100%; display: flex; justify-content: space-between; align-items: center;">
            <a href="dashboard.php" style="text-decoration: none; font-size: 1.5rem; font-weight: 800; color: #111827;">
                Serve<span style="color: #F59E0B;">Now</span>
            </a>
            <div style="display: flex; align-items: center; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div style="width: 36px; height: 36px; background: #111827; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <span class="hide-mobile" style="font-weight: 600; color: #111827;"><?= htmlspecialchars(explode(' ', trim($user['name']))[0]) ?></span>
                </div>
                <a href="../auth/logout.php" style="color: #ef4444; font-weight: 700; text-decoration: none; padding: 6px 12px; border: 1px solid #fca5a5; border-radius: 8px; transition: 0.2s;">Logout</a>
            </div>
        </div>
    </nav>

    <main class="dashboard-container">

        <div style="margin-bottom: 40px;">
            <h1 style="font-size: 2rem; color: #111827; font-weight: 800;">Hi, <?= htmlspecialchars(explode(' ', trim($user['name']))[0]) ?> 👋</h1>
            <p style="color: #6B7280; font-weight: 500; font-size: 1.1rem;">Manage your service requests and bookings.</p>
        </div>

        <section style="margin-bottom: 48px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; border-bottom: 2px solid #E5E7EB; padding-bottom: 12px;">
                <h2 style="font-size: 1.3rem; font-weight: 800; color: #111827; margin: 0;">Your Active Requests</h2>
            </div>

            <?php if ($requests->num_rows > 0): ?>
                <div class="requests-grid">
                    <?php while ($req = $requests->fetch_assoc()): ?>
                        <div class="request-card">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                    <h3 style="font-size: 1.15rem; color: #111827; font-weight: 800; margin: 0; line-height: 1.3;"><?= htmlspecialchars($req['title']) ?></h3>
                                    <?php
                                    // ACCURATE SMART BADGE SYSTEM
                                    $is_completed = ($req['status'] === 'completed' || $req['job_status'] === 'completed');
                                    $is_scheduled = (in_array($req['job_status'], ['scheduled', 'provider_arrived', 'completion_pending']) || $req['status'] === 'scheduled');

                                    if ($is_completed) {
                                        $statusClass = 'background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;';
                                        $statusText = 'Job Completed';
                                    } elseif ($is_scheduled) {
                                        $statusClass = 'background: #ECFDF5; color: #10B981; border: 1px solid #A7F3D0;';
                                        $statusText = 'Provider Scheduled';
                                    } else {
                                        $statusClass = 'background: #EEF2FF; color: #4F46E5; border: 1px solid #C7D2FE;';
                                        $statusText = 'Open for Bids';
                                    }
                                    ?>
                                    <span style="font-size: 0.7rem; font-weight: 800; padding: 4px 8px; border-radius: 6px; text-transform: uppercase; white-space: nowrap; margin-left: 12px; <?= $statusClass ?>">
                                        <?= $statusText ?>
                                    </span>
                                </div>

                                <p style="color: #64748B; font-size: 0.9rem; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 6px;">
                                    📅 <?= date('d M Y', strtotime($req['requested_date'])) ?> &nbsp;•&nbsp; 🕓 <?= date('h:i A', strtotime($req['start_time'])) ?>
                                </p>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 16px;">

                                <div style="font-weight: 700; font-size: 0.95rem;">
                                    <?php if (!$is_completed && !$is_scheduled): ?>
                                        <?php if ($req['bid_count'] > 0): ?>
                                            <span style="color: #D97706;">🟡 <?= $req['bid_count'] ?> Bids Received</span>
                                        <?php else: ?>
                                            <span style="color: #94A3B8;">⏳ Waiting for bids...</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if ($req['job_status'] === 'completion_pending'): ?>
                                            <span style="color: #D97706;">⏳ Awaiting Your Review</span>
                                        <?php elseif ($req['job_status'] === 'completed'): ?>
                                            <span style="color: #10B981;">✅ Completed</span>
                                        <?php elseif ($req['job_status'] === 'provider_arrived'): ?>
                                            <span style="color: #4F46E5;">📍 Provider Arrived</span>
                                        <?php else: ?>
                                            <span style="color: #10B981;">✅ Provider Assigned</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <?php if (!$is_completed && !$is_scheduled): ?>
                                        <a href="view_bids.php?id=<?= $req['id'] ?>" class="btn btn-outline" style="padding: 6px 16px; font-size: 0.85rem; border-width: 2px;">View Bids</a>
                                    <?php elseif ($req['job_status'] === 'completion_pending'): ?>
                                        <a href="review_job.php?id=<?= $req['job_id'] ?>" class="btn btn-review" style="padding: 8px 16px; font-size: 0.85rem;">⭐ Rate & Confirm</a>
                                    <?php elseif ($req['job_status'] === 'completed'): ?>
                                        <a href="review_job.php?id=<?= $req['job_id'] ?>" class="btn btn-outline" style="padding: 6px 16px; font-size: 0.85rem; border-color: #CBD5E1; color: #64748B;">View Review</a>
                                    <?php else: ?>
                                        <span style="color: #94A3B8; font-size: 0.85rem; font-weight: 600;">On the way</span>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="padding: 50px 20px; text-align: center; background: #fff; border: 2px dashed #E5E7EB; border-radius: 16px;">
                    <div style="font-size: 3rem; margin-bottom: 16px;">📝</div>
                    <h3 style="color: #111827; font-size: 1.3rem; margin-bottom: 8px; font-weight: 800;">No Active Requests</h3>
                    <p style="color: #6B7280; font-size: 1rem; font-weight: 500;">You haven't posted any service requests yet. Pick a category below to get started!</p>
                </div>
            <?php endif; ?>
        </section>

        <section>
            <h2 style="font-size: 1.3rem; font-weight: 800; color: #111827; margin-bottom: 20px;">Need help with something else?</h2>
            <div class="services-grid">
                <?php if ($categories && $categories->num_rows > 0): ?>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <div class="category-card" onclick="startBooking(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name'], ENT_QUOTES) ?>')" style="padding: 24px 16px; text-align: center; background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; cursor: pointer; transition: 0.2s;">
                            <div class="icon-wrapper" style="width: 64px; height: 64px; font-size: 2rem; margin: 0 auto 16px auto; background: #FFFBEB; border-radius: 16px; display: flex; align-items: center; justify-content: center;"><?= $cat['icon_emoji'] ?></div>
                            <h3 style="font-size: 1.05rem; font-weight: 700; color: #111827; margin: 0;"><?= htmlspecialchars($cat['name']) ?></h3>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <div id="booking-overlay" class="wizard-overlay">
        <div class="wizard-modal">
            <div class="wizard-header">
                <button class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem; display:none; color: #111827;" id="booking-back" onclick="goBackToSubcats()">&larr; Back</button>
                <h3 id="booking-title" style="font-size: 1.2rem; color: #111827; font-weight: 800; margin: 0;">Select Service</h3>
                <button class="close-btn" onclick="closeBooking()">&times;</button>
            </div>

            <div class="wizard-body">
                <div id="step-subcats">
                    <p style="color: #6B7280; margin-bottom: 20px; font-weight: 500; font-size: 1.05rem;">Choose the specific service you need.</p>
                    <div id="subcat-list"></div>
                </div>

                <div id="step-options" style="display: none;">
                    <p style="color: #6B7280; margin-bottom: 20px; font-weight: 500; font-size: 1.05rem;">Help providers give you an accurate bid.</p>
                    <div id="options-list"></div>
                </div>
            </div>

            <div class="wizard-footer" id="booking-footer" style="display: none;">
                <button class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 1.1rem; font-weight: 700;" onclick="continueToSchedule()">Continue to Scheduling &rarr;</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>

    <script>
        let bookingDraft = {
            category_id: null,
            category_name: '',
            subcategory_id: null,
            subcategory_name: '',
            options: {}
        };

        // Add hover effects dynamically to the new grid cards
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.borderColor = '#F59E0B';
                card.style.transform = 'translateY(-4px)';
                card.style.boxShadow = '0 10px 20px rgba(0,0,0,0.05)';
            });
            card.addEventListener('mouseleave', () => {
                card.style.borderColor = '#E5E7EB';
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = 'none';
            });
        });

        function startBooking(categoryId, categoryName) {
            bookingDraft.category_id = categoryId;
            bookingDraft.category_name = categoryName;

            document.getElementById('booking-overlay').classList.add('active');
            document.getElementById('booking-title').innerText = categoryName;

            fetchSubcategories(categoryId);
        }

        function closeBooking() {
            document.getElementById('booking-overlay').classList.remove('active');
            bookingDraft.options = {}; // reset options
        }

        function goBackToSubcats() {
            document.getElementById('step-subcats').style.display = 'block';
            document.getElementById('step-options').style.display = 'none';
            document.getElementById('booking-back').style.display = 'none';
            document.getElementById('booking-footer').style.display = 'none';
            document.getElementById('booking-title').innerText = bookingDraft.category_name;
        }

        async function fetchSubcategories(categoryId) {
            goBackToSubcats(); // Reset view state
            const container = document.getElementById('subcat-list');
            container.innerHTML = '<div style="text-align:center; padding:40px; color: #64748b;">Loading services...</div>';

            const formData = new FormData();
            formData.append('category_id', categoryId);

            try {
                const res = await fetch('../api/get_subcategories.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.length === 0) {
                    container.innerHTML = '<div style="text-align:center; padding:40px; color: #64748b; font-weight: 500;">No specific services found in this category.</div>';
                    return;
                }

                let html = '';
                data.forEach(sub => {
                    const iconHtml = (sub.icon_emoji && sub.icon_emoji !== 'null') ? `<div style="font-size: 2.2rem; background: #F8FAFC; width: 56px; height: 56px; border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid #E2E8F0;">${sub.icon_emoji}</div>` : '';
                    html += `
                        <div class="subcat-card" onclick="selectSubcategory(${sub.id}, '${sub.name.replace(/'/g, "\\'")}')" style="align-items: flex-start; padding: 20px;">
                            ${iconHtml}
                            <div style="flex: 1;">
                                <h4 style="font-size: 1.1rem; color: #111827; font-weight: 800; margin-bottom: 6px;">${sub.name}</h4>
                                <p style="font-size: 0.9rem; color: #64748b; font-weight: 500; margin: 0; line-height: 1.4;">${sub.short_description}</p>
                            </div>
                        </div>
                    `;
                });
                container.innerHTML = html;
            } catch (error) {
                container.innerHTML = '<div style="color: red; padding: 20px;">Failed to load services.</div>';
            }
        }

        function selectSubcategory(subId, subName) {
            bookingDraft.subcategory_id = subId;
            bookingDraft.subcategory_name = subName;
            fetchOptions(subId);
        }

        async function fetchOptions(subId) {
            document.getElementById('step-subcats').style.display = 'none';
            document.getElementById('step-options').style.display = 'block';
            document.getElementById('booking-back').style.display = 'block';
            document.getElementById('booking-title').innerText = bookingDraft.subcategory_name;

            const container = document.getElementById('options-list');
            container.innerHTML = '<div style="text-align:center; padding:40px; color: #64748b;">Loading options...</div>';

            const formData = new FormData();
            formData.append('subcategory_id', subId);

            try {
                const res = await fetch('../api/get_options.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.length === 0) {
                    continueToSchedule();
                    return;
                }

                let html = '';
                data.forEach(group => {
                    html += `<h4 style="margin: 24px 0 16px; font-size: 1.05rem; font-weight: 800; color: #111827;">${group.label}</h4>
                             <div class="option-cards-grid">`;

                    group.options.forEach(opt => {
                        const iconHtml = (opt.icon_emoji && opt.icon_emoji !== 'null') ? `<div style="font-size: 1.4rem;">${opt.icon_emoji}</div>` : '';
                        html += `
                            <div class="option-card" id="opt-${group.group_id}-${opt.id}" onclick="toggleOption(${group.group_id}, '${group.label.replace(/'/g, "\\'")}', ${opt.id}, '${opt.label.replace(/'/g, "\\'")}')" style="margin-bottom:0; padding: 16px;">
                                ${iconHtml}
                                <div style="font-weight: 700; font-size: 0.95rem; color: #1E293B;">${opt.label}</div>
                            </div>
                        `;
                    });
                    html += `</div>`;
                });

                container.innerHTML = html;
                document.getElementById('booking-footer').style.display = 'block';
            } catch (error) {
                container.innerHTML = '<div style="color: red; padding: 20px;">Failed to load options.</div>';
            }
        }

        function toggleOption(groupId, groupLabel, optId, optLabel) {
            if (bookingDraft.options[groupId]) {
                const prevId = bookingDraft.options[groupId].id;
                const prevCard = document.getElementById(`opt-${groupId}-${prevId}`);
                if (prevCard) prevCard.classList.remove('selected');
            }

            bookingDraft.options[groupId] = {
                group_label: groupLabel,
                id: optId,
                label: optLabel
            };
            document.getElementById(`opt-${groupId}-${optId}`).classList.add('selected');
        }

        function continueToSchedule() {
            sessionStorage.setItem('serveNowDraft', JSON.stringify(bookingDraft));
            document.querySelector('#booking-footer button').innerText = "Loading Schedule...";
            window.location.href = 'schedule.php';
        }
    </script>
</body>

</html>