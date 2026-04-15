<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $regNo = trim($_POST['regNo']);
    $password = $_POST['password'];

    // Search ONLY by Registration Number
    $sql = "SELECT userID, fullName, passwordHash, role FROM Users WHERE registrationNo = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $regNo);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['passwordHash'])) {
            // Start session if not started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            // Set ALL session variables needed by both Admin and Voter
            $_SESSION['userID'] = $user['userID'];
            $_SESSION['name'] = $user['fullName']; 
            $_SESSION['role'] = $user['role'];

            //When Log in Fails
            $action = "Failed login attempt for regno: " . $regNo;
            $ip = $_SERVER['REMOTE_ADDR'];

            $stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress, activityTime) VALUES (NULL, ?, ?, NOW())");
            $stmt->bind_param("ss", $action, $ip);
            $stmt->execute();
            // When Log in succeeds
            $action = "UserLogged in Successfully";
            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt = $conn->prepare("INSERT INTO auditLog (userID, action, ipAddress, activityTime) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iss", $user['userID'], $action, $ip);
            $stmt->execute();

            // Role-based redirection
            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        }
    }
    header("Location: index.php?error=invalid_credentials");
    exit();
    if (!$log_stmt->execute()) {
    die("Audit Log Error: " . $log_stmt->error);
}
}
?>