<?php

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Account - ServeNow</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .notice-card {
            text-align: center;
            padding: 40px;
            max-width: 500px;
            margin: 100px auto;
        }

        .notice-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="auth-wrapper section-pad">
        <div class="auth-card notice-card">
            <div class="notice-icon">✉️</div>
            <h2 class="auth-title">Check Your Email</h2>
            <p class="auth-subtitle">
                Thank you for joining ServeNow! Your provider account has been created,
                but it is currently <strong>pending verification</strong>.
            </p>
            <p class="text-muted" style="margin-top: 20px; font-size: 0.9rem;">
                Please check your inbox (and spam folder) for an activation link.
                Once verified, you will be able to log in and start bidding on jobs.
            </p>
            <a href="../index.php" class="btn btn-primary" style="margin-top: 30px;">Return Home</a>
        </div>
    </div>
</body>

</html>