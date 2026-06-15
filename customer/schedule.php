<?php

require_once '../config.php';
require_once '../functions.php';

// Security Check: Only logged-in customers can access this page
if (!isLoggedIn() || !isCustomer()) {
    redirectTo('auth/login.php');
}

$user = getUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Schedule Service - ServeNow</title>

    <!-- MATCHING INDEX.PHP FONT -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           ServeNow — Perfect Match to index.php Styles
           ============================================================ */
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

        /* --- Perfect Navbar Match --- */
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

        /* --- Layout --- */
        .container-sm {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-pad {
            padding: 40px 0;
        }

        .page-header {
            text-align: center;
            margin-bottom: 24px;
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

        /* --- Auth Card Match --- */
        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            padding: 32px 24px;
            width: 100%;
            box-shadow: var(--shadow-lg);
            text-align: left;
            margin-bottom: 40px;
        }

        @media (min-width: 600px) {
            .auth-card {
                padding: 40px;
            }
        }

        /* --- Form Elements --- */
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

        /* --- Buttons --- */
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

        /* --- Summary Box --- */
        .summary-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
        }

        .summary-item {
            font-size: 0.95rem;
            color: var(--text-secondary);
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .summary-item span.label {
            font-weight: 600;
            color: var(--navy);
            flex: 1;
        }

        .summary-item span.value {
            font-weight: 600;
            color: var(--navy);
            text-align: right;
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
    </style>
</head>

<body>

    <!-- NAVBAR (Perfectly matching index.php layout) -->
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

    <!-- MAIN CONTENT -->
    <main class="container-sm section-pad fade-in">

        <div class="page-header">
            <h1>Finalize Request</h1>
            <p>Tell us when and where you need the service.</p>
        </div>

        <!-- Schedule Form UI -->
        <div class="auth-card" id="form-wrapper" style="display: none;">

            <!-- Dynamic Summary Box -->
            <div class="summary-box" id="draft-summary">
                <div style="font-weight: 800; color: var(--navy); margin-bottom: 16px; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.3rem;">📋</span> Service Details
                </div>
                <div id="summary-content">
                    <!-- Populated by JS -->
                </div>
            </div>

            <form id="schedule-form" onsubmit="submitJobRequest(event)">
                <div class="form-group">
                    <label class="form-label">Preferred Date <span style="color: #ef4444;">*</span></label>
                    <input type="date" id="job_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Preferred Time Slot <span style="color: #ef4444;">*</span></label>
                    <select id="time_slot" class="form-control" required>
                        <option value="">Select a time</option>
                        <option value="Morning (8 AM - 12 PM)">Morning (8 AM - 12 PM)</option>
                        <option value="Afternoon (12 PM - 4 PM)">Afternoon (12 PM - 4 PM)</option>
                        <option value="Evening (4 PM - 8 PM)">Evening (4 PM - 8 PM)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Service Address <span style="color: #ef4444;">*</span></label>
                    <textarea id="address" class="form-control" placeholder="House/Flat No, Building, Street, Area" required><?php echo htmlspecialchars($user['area'] . ', ' . $user['city']); ?></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 32px;">
                    <label class="form-label">Additional Notes (Optional)</label>
                    <textarea id="notes" class="form-control" placeholder="Any specific details the provider should know?"></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-full" id="submit-btn">Post Job Request</button>
            </form>
        </div>

        <!-- Error State UI -->
        <div class="auth-card" id="error-state" style="display: none; text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 16px;">⚠️</div>
            <h2 style="font-size: 1.5rem; margin-bottom: 8px; color: var(--navy); font-weight: 800;">No Draft Found</h2>
            <p style="color: var(--text-muted); margin-bottom: 24px;">It looks like you haven't selected a service yet.</p>
            <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </main>

    <!-- Global JS utilities -->
    <script src="../assets/js/main.js"></script>
    <script>
        // Initialize page by reading sessionStorage
        document.addEventListener('DOMContentLoaded', () => {
            const draftRaw = sessionStorage.getItem('serveNowDraft');

            if (!draftRaw) {
                document.getElementById('error-state').style.display = 'block';
                return;
            }

            try {
                const draft = JSON.parse(draftRaw);
                document.getElementById('form-wrapper').style.display = 'block';

                let html = `<div class="summary-item"><span style="color:var(--saffron);">✓</span> <span class="label">Category:</span> <span class="value">${draft.category_name}</span></div>`;
                html += `<div class="summary-item"><span style="color:var(--saffron);">✓</span> <span class="label">Service:</span> <span class="value">${draft.subcategory_name}</span></div>`;

                if (draft.options && Object.keys(draft.options).length > 0) {
                    html += `<div style="margin-top: 16px; padding-top: 16px; border-top: 1px dashed var(--border);">`;
                    html += `<div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 12px; font-weight: 700; letter-spacing: 0.5px;">Your Selections</div>`;
                    for (const key in draft.options) {
                        html += `<div class="summary-item"><span style="color:var(--saffron); font-size:1.2rem; line-height:1;">•</span> <span class="label">${draft.options[key].group_label}:</span> <span class="value">${draft.options[key].label}</span></div>`;
                    }
                    html += `</div>`;
                }

                document.getElementById('summary-content').innerHTML = html;

            } catch (e) {
                document.getElementById('error-state').style.display = 'block';
            }
        });

        // Submit Logic
        async function submitJobRequest(e) {
            e.preventDefault();

            const btn = document.getElementById('submit-btn');
            btn.innerText = "Posting...";
            btn.disabled = true;

            const draft = JSON.parse(sessionStorage.getItem('serveNowDraft'));

            const payload = {
                category_id: draft.category_id,
                subcategory_id: draft.subcategory_id,
                options_json: JSON.stringify(draft.options),
                job_date: document.getElementById('job_date').value,
                time_slot: document.getElementById('time_slot').value,
                address: document.getElementById('address').value,
                notes: document.getElementById('notes').value
            };

            const response = await apiCall('../api/post_job.php', payload, 'POST');

            if (response.success) {
                showToast("Job posted successfully!", "success");
                sessionStorage.removeItem('serveNowDraft'); // Clear draft

                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 1500);
            } else {
                showToast(response.error || "Failed to post job.", "error");
                btn.innerText = "Post Job Request";
                btn.disabled = false;
            }
        }
    </script>
</body>

</html>