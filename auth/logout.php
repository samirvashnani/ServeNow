<?php



require_once '../config.php';

// Securely destroy the session
session_unset();
session_destroy();

// Redirect back to the homepage
header("Location: ../index.php");
exit();
