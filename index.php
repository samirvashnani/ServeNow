<?php


// FIX: Prevent browser caching so the login state is always fresh and accurate.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';
require_once 'functions.php';

// Fetch login status once at the top so JavaScript can use it globally
$is_logged_in = isLoggedIn();
$user = $is_logged_in ? getUser() : null;

// Fetch active service categories from the database for Screen 1
$query = "SELECT id, name, icon_emoji FROM service_categories WHERE is_active = 1 ORDER BY display_order ASC";
$categories_result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>ServeNow - Premium Home Services</title>

    <!-- Google Fonts: Plus Jakarta Sans for a premium, modern look -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FIX: EXPOSING PHP LOGIN STATE TO JS WIZARD -->
    <script>
        const USER_IS_LOGGED_IN = <?= $is_logged_in ? 'true' : 'false' ?>;
        const USER_ROLE = '<?= $is_logged_in ? $user['role'] : '' ?>';

        // UX Fix: Auto-open wizard if arriving from dashboard via a category link
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const catId = urlParams.get('category');
            if (catId) {
                // Compatible with both pickCategory and startWizard function names
                const catCard = document.querySelector(`.category-card[onclick*="pickCategory(${catId}"]`) ||
                    document.querySelector(`.category-card[onclick*="startWizard(${catId}"]`);
                if (catCard) {
                    catCard.click();
                }
            }
        });
    </script>

    <style>
        /* ============================================================
           ServeNow — Premium Mobile-First Embedded Stylesheet
           ============================================================ */

        :root {
            /* Core Colors */
            --navy: #1a1f36;
            --navy-light: #2d3561;
            --saffron: #f59e0b;
            --saffron-dark: #d97706;
            --saffron-bg: #fffbeb;
            --green: #10b981;
            --red: #ef4444;
            --blue: #3b82f6;

            /* Neutrals */
            --bg: #fafaf8;
            --surface: #ffffff;
            --border: #e5e7eb;
            --text-primary: #111827;
            --text-secondary: #4b5563;
            --text-muted: #9ca3af;

            /* UI Elements */
            --font: 'Plus Jakarta Sans', system-ui, sans-serif;
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;

            /* Shadows for depth */
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05), 0 2px 4px rgba(0, 0, 0, 0.03);
            --shadow-lg: 0 12px 24px rgba(0, 0, 0, 0.08);
            --shadow-float: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);

            /* Transitions */
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* --- Reset & Base (Mobile First) --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font);
            background-color: var(--bg);
            color: var(--text-primary);
            font-size: 16px;
            /* 16px prevents iOS auto-zoom on inputs */
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            padding-top: 70px;
            /* Space for fixed navbar */
        }

        a {
            text-decoration: none;
            color: inherit;
            transition: var(--transition);
        }

        ul {
            list-style: none;
        }

        button {
            font-family: var(--font);
        }

        /* --- Typography --- */
        h1,
        h2,
        h3,
        h4 {
            font-weight: 700;
            line-height: 1.2;
            color: var(--navy);
        }

        h1 {
            font-size: clamp(2rem, 5vw, 3rem);
            letter-spacing: -1px;
        }

        h2 {
            font-size: clamp(1.5rem, 4vw, 2rem);
        }

        p {
            color: var(--text-secondary);
        }

        /* --- Layout Containers --- */
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .container-sm {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-pad {
            padding: 40px 0;
        }

        .hidden {
            display: none !important;
        }

        /* --- Navbar (Glassmorphism) --- */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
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

        /* Hide text links on mobile, keep buttons/avatars */
        .navbar-link {
            display: none;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-secondary);
        }

        .navbar-link:hover {
            color: var(--navy);
        }

        @media (min-width: 768px) {
            .navbar-link {
                display: block;
            }
        }

        /* --- Hero Section --- */
        .hero {
            background: var(--navy);
            padding: 60px 20px 50px;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 var(--radius-xl) var(--radius-xl);
            margin-bottom: 20px;
        }

        /* Soft glowing orbs in background */
        .hero::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -50px;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.15) 0%, transparent 70%);
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.15) 0%, transparent 70%);
        }

        .hero-eyebrow {
            display: inline-block;
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: var(--saffron);
            padding: 6px 16px;
            border-radius: 100px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 24px;
            position: relative;
            z-index: 2;
        }

        .hero h1 {
            color: white;
            margin-bottom: 16px;
            position: relative;
            z-index: 2;
        }

        .hero h1 em {
            color: var(--saffron);
            font-style: normal;
        }

        .hero p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            max-width: 500px;
            margin: 0 auto 32px;
            position: relative;
            z-index: 2;
        }

        .hero-trust {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 16px;
            position: relative;
            z-index: 2;
        }

        .hero-trust-item {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
        }

        .hero-trust-item .dot {
            width: 8px;
            height: 8px;
            background: var(--green);
            border-radius: 50%;
        }

        /* --- Fluid Category Grid --- */
        /* This is the magic grid that fixes the PC squishing and mobile stacking automatically */
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }

        @media (min-width: 768px) {
            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 24px;
            }
        }

        .category-card {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px 16px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 140px;
            /* Touch friendly */
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        .category-card:hover,
        .category-card:active {
            transform: translateY(-4px);
            border-color: var(--saffron);
            box-shadow: var(--shadow-float);
        }

        .cat-icon {
            width: 64px;
            height: 64px;
            background: var(--saffron-bg);
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 12px;
            transition: var(--transition);
        }

        .category-card:hover .cat-icon {
            transform: scale(1.1);
            background: var(--navy);
        }

        .cat-name {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--navy);
            line-height: 1.3;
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
            text-align: center;
            width: 100%;
            /* Mobile default */
        }

        @media (min-width: 480px) {
            .btn {
                width: auto;
            }

            .btn-full {
                width: 100%;
            }
        }

        .btn-primary {
            background: var(--saffron);
            color: var(--navy);
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.2);
        }

        .btn-primary:hover,
        .btn-primary:active {
            background: var(--saffron-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(245, 158, 11, 0.3);
        }

        .btn-navy {
            background: var(--navy);
            color: white;
        }

        .btn-navy:hover,
        .btn-navy:active {
            background: var(--navy-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26, 31, 54, 0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text-primary);
        }

        .btn-outline:hover,
        .btn-outline:active {
            border-color: var(--navy);
            color: var(--navy);
            background: var(--bg);
        }

        .btn-ghost {
            background: transparent;
            color: var(--text-secondary);
            padding: 8px 16px;
            width: auto;
        }

        .btn-ghost:hover {
            background: var(--bg);
            color: var(--navy);
            border-radius: var(--radius-sm);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.9rem;
            width: auto;
        }

        /* --- Wizard Elements --- */
        .wizard-header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 0;
            position: sticky;
            top: 70px;
            z-index: 100;
        }

        .wizard-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            background: none;
            padding: 8px 0;
            margin-bottom: 8px;
            transition: var(--transition);
            -webkit-tap-highlight-color: transparent;
        }

        .wizard-back:hover {
            color: var(--navy);
            transform: translateX(-4px);
        }

        .wizard-progress {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .wizard-step {
            flex: 1;
            height: 6px;
            background: var(--border);
            border-radius: 3px;
            transition: var(--transition);
        }

        .wizard-step.done {
            background: var(--green);
        }

        .wizard-step.active {
            background: var(--saffron);
        }

        .page-header {
            margin-bottom: 24px;
            text-align: center;
        }

        .page-header h2 {
            margin-bottom: 8px;
        }

        /* --- Screen 3: Option Cards --- */
        .selection-summary {
            background: var(--saffron-bg);
            border-bottom: 1px solid rgba(245, 158, 11, 0.2);
            padding: 16px 0;
        }

        .summary-chip {
            display: inline-flex;
            align-items: center;
            background: white;
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: var(--navy);
            font-size: 0.85rem;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 100px;
        }

        .option-group {
            margin-bottom: 32px;
        }

        .option-group-label {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 16px;
        }

        .option-cards {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .option-card {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: var(--radius);
            padding: 14px 20px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        .option-card:hover,
        .option-card:active {
            border-color: var(--saffron);
            background: var(--saffron-bg);
        }

        .option-card.selected {
            background: var(--navy);
            border-color: var(--navy);
            color: white;
            box-shadow: var(--shadow);
        }

        /* --- Screen 4: Auth & OTP --- */
        .auth-wrapper {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            padding: 32px 24px;
            width: 100%;
            box-shadow: var(--shadow-lg);
            text-align: center;
        }

        @media (min-width: 600px) {
            .auth-card {
                padding: 48px 40px;
            }
        }

        .auth-logo .logo-text {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 24px;
        }

        .auth-logo span {
            color: var(--saffron);
        }

        .auth-title {
            font-size: 1.5rem;
            margin-bottom: 8px;
        }

        .auth-subtitle {
            font-size: 0.95rem;
            margin-bottom: 32px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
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
            -webkit-appearance: none;
        }

        .form-control:focus {
            border-color: var(--navy);
            background: var(--surface);
            box-shadow: 0 0 0 4px rgba(26, 31, 54, 0.1);
        }

        /* Perfect Mobile OTP Boxes */
        .otp-boxes {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin: 24px 0;
        }

        .otp-box {
            width: 45px;
            height: 55px;
            border: 2px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 1.5rem;
            font-weight: 800;
            text-align: center;
            color: var(--navy);
            background: var(--bg);
            outline: none;
            transition: var(--transition);
            padding: 0;
        }

        @media (max-width: 350px) {
            .otp-box {
                width: 38px;
                height: 48px;
                font-size: 1.2rem;
            }
        }

        .otp-box:focus {
            border-color: var(--saffron);
            background: var(--surface);
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.15);
        }

        .otp-box.filled {
            border-color: var(--navy);
            background: var(--surface);
        }

        .verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            border: 1px solid #10b981;
            color: #047857;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 6px 16px;
            border-radius: 100px;
            margin-bottom: 16px;
        }

        .otp-timer {
            margin-top: 24px;
            font-size: 0.9rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .otp-timer .timer-count {
            color: var(--navy);
            font-weight: 800;
        }

        .otp-resend {
            color: var(--blue);
            font-weight: 700;
            cursor: pointer;
            display: none;
        }

        /* --- Utilities --- */
        .mt-12 {
            margin-top: 12px;
        }

        .mt-16 {
            margin-top: 16px;
        }

        .mt-24 {
            margin-top: 24px;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--text-muted);
        }

        .text-navy {
            color: var(--navy);
        }

        .w-full {
            width: 100%;
        }

        /* Smooth Fade In Animation */
        .fade-in {
            animation: fadeIn 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards;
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

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-inner">
            <a href="index.php" class="navbar-logo">
                <div class="logo-icon">S</div>
                Serve<span>Now</span>
            </a>

            <div class="navbar-actions">
                <?php if ($is_logged_in): ?>
                    <a href="<?php echo isProvider() ? 'provider/dashboard.php' : (isAdmin() ? 'admin/dashboard.php' : 'customer/dashboard.php'); ?>" class="navbar-link">Dashboard</a>
                    <a href="auth/logout.php" class="btn btn-ghost">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php" class="navbar-link">Login</a>
                    <a href="provider_join.php" class="btn btn-primary btn-sm">Join as Provider</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main>

        <!-- WIZARD CONTAINER -->
        <div id="wizard-container">

            <!-- ==========================================
                 SCREEN 1: HERO & CATEGORY GRID 
                 ========================================== -->
            <div id="screen-1" class="fade-in">
                <div class="hero">
                    <div class="container-sm">
                        <div class="hero-eyebrow">✨ Quality Assured Services</div>
                        <h1>Find trusted home <em>experts</em> instantly</h1>
                        <p>Post your requirement. Get bids from verified professionals. Choose the best.</p>
                        <div class="hero-trust">
                            <span class="hero-trust-item"><span class="dot"></span> Verified Pros</span>
                            <span class="hero-trust-item"><span class="dot"></span> Fair Pricing</span>
                            <span class="hero-trust-item"><span class="dot"></span> Secure</span>
                        </div>
                    </div>
                </div>

                <div class="section-pad container">
                    <h2 class="text-center" style="margin-bottom: 8px;">What do you need help with?</h2>
                    <p class="text-center text-muted">Select a category to get started.</p>

                    <div class="category-grid">
                        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                            <?php while ($cat = $categories_result->fetch_assoc()): ?>
                                <div class="category-card" onclick="pickCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name'], ENT_QUOTES) ?>')">
                                    <div class="cat-icon"><?= $cat['icon_emoji'] ?></div>
                                    <div class="cat-name"><?= htmlspecialchars($cat['name']) ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: var(--surface); border-radius: var(--radius-lg); border: 2px dashed var(--border);">
                                <div style="font-size: 2rem; margin-bottom: 10px;">🛠️</div>
                                <h3 style="color: var(--text-muted);">No services available right now.</h3>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 SCREEN 2: SUBCATEGORY GRID 
                 ========================================== -->
            <div id="screen-2" class="hidden">
                <div class="wizard-header">
                    <div class="container-sm">
                        <button class="wizard-back" onclick="goBack(1)">← Back</button>
                        <div class="wizard-progress">
                            <div class="wizard-step done"></div>
                            <div class="wizard-step active"></div>
                            <div class="wizard-step"></div>
                            <div class="wizard-step"></div>
                        </div>
                    </div>
                </div>
                <div class="section-pad container-sm fade-in">
                    <div class="page-header">
                        <h2 id="screen-2-title">Select a Service</h2>
                        <p>Choose the specific service you need help with today.</p>
                    </div>
                    <!-- Reuse the fluid category-grid for subcategories to keep the UI consistent -->
                    <div id="subcategory-grid" class="category-grid">
                        <!-- Loaded dynamically via JS -->
                    </div>
                </div>
            </div>

            <!-- ==========================================
                 SCREEN 3: OPTION CARDS 
                 ========================================== -->
            <div id="screen-3" class="hidden">
                <div class="wizard-header">
                    <div class="container-sm">
                        <button class="wizard-back" onclick="goBack(2)">← Back</button>
                        <div class="wizard-progress">
                            <div class="wizard-step done"></div>
                            <div class="wizard-step done"></div>
                            <div class="wizard-step active"></div>
                            <div class="wizard-step"></div>
                        </div>
                    </div>
                </div>

                <div class="selection-summary">
                    <div class="container-sm">
                        <span class="summary-chip" id="summary-cat"></span>
                        <span class="summary-chip" id="summary-subcat" style="margin-left: 8px;"></span>
                    </div>
                </div>

                <div class="section-pad container-sm fade-in">
                    <div class="page-header">
                        <h2 id="screen-3-title">Tell us more</h2>
                        <p>Help providers give you an accurate bid.</p>
                    </div>

                    <div id="options-container">
                        <!-- Option groups loaded dynamically via JS -->
                    </div>

                    <!-- FIX: Connected to the Smart Bypass Script Below -->
                    <button id="btn-next-options" class="btn btn-primary btn-full mt-24 hidden" onclick="handleContinue()">
                        Continue to Next Step →
                    </button>
                </div>
            </div>

            <!-- ==========================================
                 SCREEN 4: OTP / CONTACT 
                 ========================================== -->
            <div id="screen-4" class="hidden">
                <div class="wizard-header">
                    <div class="container-sm">
                        <button class="wizard-back" onclick="goBack(3)">← Back</button>
                        <div class="wizard-progress">
                            <div class="wizard-step done"></div>
                            <div class="wizard-step done"></div>
                            <div class="wizard-step done"></div>
                            <div class="wizard-step active"></div>
                        </div>
                    </div>
                </div>

                <div class="auth-wrapper section-pad container-sm fade-in">
                    <div class="auth-card">
                        <div class="auth-logo">
                            <div class="logo-text">Serve<span>Now</span></div>
                        </div>

                        <h2 class="auth-title">Almost There!</h2>
                        <p class="auth-subtitle">Verify your email to securely post your request and receive bids.</p>

                        <!-- Step 4A: Enter Email -->
                        <div id="otp-email-step">
                            <div class="form-group">
                                <label class="form-label">Email Address</label>
                                <input type="email" id="customer-email" class="form-control" placeholder="e.g. name@example.com" required>
                            </div>
                            <button class="btn btn-primary btn-full mt-12" onclick="sendLoginOTP()">
                                Send Verification Code
                            </button>
                            <p class="text-center mt-24 text-muted">
                                Already have an account? <br><a href="auth/login.php" class="text-navy" style="font-weight: 800; margin-top: 4px; display: inline-block;">Login with Password</a>
                            </p>
                        </div>

                        <!-- Step 4B: Verify OTP -->
                        <div id="otp-verify-step" class="hidden">
                            <div class="verified-badge">
                                ✉️ Code sent to <span id="display-email"></span>
                            </div>

                            <div class="form-group mt-16">
                                <label class="form-label text-center w-full">Enter 6-digit code</label>
                                <div class="otp-boxes">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                    <input type="text" class="otp-box" inputmode="numeric" maxlength="1" onkeyup="moveToNext(this, event)">
                                </div>
                                <input type="hidden" id="otp-code-full">
                            </div>

                            <button class="btn btn-navy btn-full mt-16" onclick="verifyLoginOTP()">
                                Verify & Continue
                            </button>

                            <!-- Timer Text updated here to allow JS modification -->
                            <div class="otp-timer">
                                <span id="timer-text">Resend code in </span><span class="timer-count" id="otp-timer">05:00</span>
                                <span class="otp-resend" id="btn-resend-otp" onclick="sendLoginOTP()">Resend Now</span>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Global JS utilities (kept modular as per architecture) -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/browse.js"></script>

    <!-- Inline script specifically for Smart Bypass & OTP box UX -->
    <script>
        // SMART LOGIN BYPASS
        function handleContinue() {
            // 1. Ensure the user's selections are saved in the browser memory
            if (typeof selectedDraft !== 'undefined') {
                sessionStorage.setItem('serveNowDraft', JSON.stringify(selectedDraft));
            }

            // 2. Intercept the flow based on live login state
            if (USER_IS_LOGGED_IN) {
                if (USER_ROLE === 'customer') {
                    if (typeof showToast === 'function') showToast("Continuing to schedule...", "success");
                    setTimeout(() => {
                        window.location.href = 'customer/schedule.php';
                    }, 600);
                } else {
                    if (typeof showToast === 'function') showToast("Only customers can post jobs. Please log in as a customer.", "error");
                }
            } else {
                // 3. User is NOT logged in. Show the OTP Auth Step.
                if (typeof goToContact === 'function') {
                    goToContact(); // Fallback for your original JS function
                } else if (typeof continueToAuth === 'function') {
                    continueToAuth();
                } else {
                    document.getElementById('screen-3').classList.add('hidden');
                    document.getElementById('screen-4').classList.remove('hidden');
                    window.scrollTo(0, 0);
                }
            }
        }

        // OTP UX Logic
        function moveToNext(current, event) {
            // Allow only numbers
            current.value = current.value.replace(/[^0-9]/g, '');

            if (current.value.length >= current.maxLength) {
                let next = current.nextElementSibling;
                if (next) {
                    next.focus();
                }
            }
            if (event.key === "Backspace") {
                let prev = current.previousElementSibling;
                if (prev) {
                    prev.focus();
                    current.value = '';
                }
            }
            // Add filled visual state
            current.classList.toggle('filled', current.value !== '');
        }
    </script>
</body>

</html>