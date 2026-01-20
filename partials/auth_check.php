<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_email'])) {
    // Store the current URL for redirect after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];

    // Show login modal via JavaScript
    echo '<script>
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof showLoginModal === "function") {
                showLoginModal();
            } else {
                // Fallback redirect if modal fails
                setTimeout(function() {
                    window.location.href = "login.php";
                }, 1000);
            }
        });
    </script>';

    // You can optionally redirect immediately:
    // header('Location: login.php');
    // exit();
}
