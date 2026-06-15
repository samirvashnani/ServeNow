<?php


function sendEmail($to, $subject, $body)
{
    // IMPORTANT FOR LIVE SERVER: 
    // You MUST change this to an actual email address created in your cPanel/Hosting!
    // Example: "no-reply@yourlivedomain.com". Do NOT use @gmail.com here.
    $senderEmail = "no-reply@servenow.online";
    $senderName = "ServeNow";

    // Strict Headers required by modern spam filters
    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: $senderName <$senderEmail>\r\n";
    $headers .= "Reply-To: $senderEmail\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // The 5th parameter (-f) sets the Return-Path. 
    // This is CRITICAL for live servers so emails aren't dropped by Gmail/Yahoo.
    $mailSent = mail($to, $subject, $body, $headers, "-f" . $senderEmail);

    if (!$mailSent) {
        error_log("Failed to send email to $to. Live server mail() function might be restricted.");
    }

    return $mailSent;
}

// --- Pre-built Email Templates ---

function emailOTP($email, $otp)
{
    $subject = "Your ServeNow Verification Code";
    $body = "<div style='font-family: sans-serif; max-width: 500px; margin: auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                <h2 style='color: #4F46E5; text-align: center;'>ServeNow Verification</h2>
                <p>Hello,</p>
                <p>Your Verification Code is:</p>
                <h1 style='text-align: center; font-size: 32px; letter-spacing: 5px; color: #111827;'>$otp</h1>
                <p style='color: #6B7280; font-size: 14px; text-align: center;'>This code will expire in 5 minutes.</p>
             </div>";
    return sendEmail($email, $subject, $body);
}

function emailBidAccepted($provider_email, $data)
{
    $subject = "Congratulations! Your Bid was Accepted - ServeNow";
    $body = "<p>Your bid for <strong>{$data['title']}</strong> has been accepted.</p><p>Job Scheduled: {$data['date']} at {$data['time']}</p>";
    return sendEmail($provider_email, $subject, $body);
}

function emailBidRejected($provider_email, $data)
{
    $subject = "Update on your Bid - ServeNow";
    $body = "<p>Unfortunately, your bid for <strong>{$data['title']}</strong> was not selected this time. Keep bidding!</p>";
    return sendEmail($provider_email, $subject, $body);
}

function emailNewRequest($provider_email, $data)
{
    $subject = "New Service Request in your Area - ServeNow";
    $body = "<p>A new request for <strong>{$data['category']}</strong> has been posted in {$data['area']}.</p><p>Log in to view and place your bid.</p>";
    return sendEmail($provider_email, $subject, $body);
}

function emailProviderArrived($customer_email, $data)
{
    $subject = "Your Service Provider has Arrived - ServeNow";
    $body = "<p><strong>{$data['provider_name']}</strong> has marked themselves as arrived for your service request.</p><p>Please log in to confirm their arrival.</p>";
    return sendEmail($customer_email, $subject, $body);
}

function emailJobComplete($customer_email, $data)
{
    $subject = "Action Required: Job Completed - ServeNow";
    $body = "<p><strong>{$data['provider_name']}</strong> has marked the job <strong>{$data['title']}</strong> as completed.</p><p>Please log in to confirm completion and leave a review.</p>";
    return sendEmail($customer_email, $subject, $body);
}

function emailDisputeRaised($admin_email, $data)
{
    $subject = "URGENT: Dispute Raised for Job #{$data['job_id']}";
    $body = "<p>A dispute has been raised by Customer ID {$data['customer_id']} for Job #{$data['job_id']}.</p><p>Reason: {$data['reason']}</p>";
    return sendEmail($admin_email, $subject, $body);
}
