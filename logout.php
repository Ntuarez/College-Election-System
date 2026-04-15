<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

if (isset($_SESSION['userID'])) { // Changed from 'user_id' to match your login script
    $userID = $_SESSION['userID'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $action = "User Logout"; // Kept simple for standard logging

    // Matches your table: logID, userID, action, ipAddress, activityTime
    $log_sql = "INSERT INTO AuditLog (userID, action, ipAddress, activityTime) VALUES (?, ?, ?, NOW())";
    $log_stmt = $conn->prepare($log_sql);
    
    if ($log_stmt) {
        $log_stmt->bind_param("iss", $userID, $action, $ip);
        $log_stmt->execute();
        $log_stmt->close();
    }
}

session_unset();
session_destroy();
$_SESSION = array();

// Destroy the session cookie if it exists
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Tell the browser NOT to cache the next page it sees
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.

// Redirect to the login page
header("Location: index.php");
exit();
?>