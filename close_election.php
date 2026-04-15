<?php
date_default_timezone_set('Africa/Nairobi');
session_start();
require 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}
    
if (isset($_GET['id'])) {
    $electionID = intval($_GET['id']);
    $adminID = $_SESSION['userID'];
    $ip = $_SERVER['REMOTE_ADDR']; // Capturing terminal IP for the audit trail

    // Fetch title for the log entry
    $stmt = $conn->prepare("SELECT title FROM Elections WHERE electionID = ?");
    $stmt->bind_param("i", $electionID);
    $stmt->execute();
    $election = $stmt->get_result()->fetch_assoc();

    if ($election) {
        $title = $election['title'];

        $conn->begin_transaction();
        try {
            // 1. Update Election Status
            $update = $conn->prepare("UPDATE Elections SET status = 'closed' WHERE electionID = ?");
            $update->bind_param("i", $electionID);
            $update->execute();

            // 2. Log the closure in auditlog
            $log_action = "Closed Election: " . $title . " - Voting window ended.";
            $log_stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress) VALUES (?, ?, ?)");
            $log_stmt->bind_param("iss", $adminID, $log_action, $ip);
            $log_stmt->execute();

            $conn->commit();
            header("Location: admin_dashboard.php?success=closed");
        } catch (Exception $e) {
            $conn->rollback();
            header("Location: admin_dashboard.php?error=update_failed");
        }
    }
}
exit();