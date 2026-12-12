
<?php

// Prevent direct output and configure session security
if (session_status() === PHP_SESSION_NONE) {

    // Session cookie security settings
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_strict_mode", "1");

    // Cookie configuration
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "domain" => "",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    // Start session
    if (!session_start()) {
        error_log("Failed to start PHP session.");
        http_response_code(500);
        exit("Unable to start your session. Please try again.");
    }
}

// Check that the session is active
if (session_status() !== PHP_SESSION_ACTIVE) {
    error_log("PHP session is not active.");
    http_response_code(500);
    exit("Session error. Please try again.");
}
