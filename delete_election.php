<?php
date_default_timezone_set('Africa/Nairobi');
session_start();
require 'db_connect.php';

// 1. Security Gatekeeper
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

if (isset($_GET['id'])) {
    $electionID = intval($_GET['id']);
    $adminID = $_SESSION['userID'];
    $ip = $_SERVER['REMOTE_ADDR'];

    // 2. Fetch the title first so we can log exactly what was deleted
    $name_query = $conn->prepare("SELECT title FROM elections WHERE electionID = ?");
    $name_query->bind_param("i", $electionID);
    $name_query->execute();
    $result = $name_query->get_result();
    
    if ($result->num_rows > 0) {
        $election = $result->fetch_assoc();
        $title = $election['title'];

        // 3. Start Transaction to ensure Log + Delete happen together
        $conn->begin_transaction();

        try {
            // 1. Log the action
            $log_action = "Deleted Election: " . $title . " (ID: " . $electionID . ")";
            $log_stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress) VALUES (?, ?, ?)");
            $log_stmt->bind_param("iss", $adminID, $log_action, $ip);
            $log_stmt->execute();

            // 2. Clear out linked Candidates (CRITICAL)
            // Even if you don't use the candidates, MySQL sees them and blocks the delete
            $del_candidates = $conn->prepare("DELETE FROM candidates WHERE electionID = ?");
            $del_candidates->bind_param("i", $electionID);
            $del_candidates->execute();

            // 3. Clear out linked Votes (If any)
            $del_votes = $conn->prepare("DELETE FROM Votes WHERE electionID = ?");
            $del_votes->bind_param("i", $electionID);
            $del_votes->execute();

            // 4. Finally, delete the election using lowercase 'elections'
            $delete_stmt = $conn->prepare("DELETE FROM elections WHERE electionID = ?");
            $delete_stmt->bind_param("i", $electionID);
            $delete_stmt->execute();

            $conn->commit();
            header("Location: admin_dashboard.php?success=election_deleted");
        } catch (Exception $e) {
            $conn->rollback();
            header("Location: admin_dashboard.php?error=delete_failed");
        }
    }
} else {
    header("Location: admin_dashboard.php");
}
exit();