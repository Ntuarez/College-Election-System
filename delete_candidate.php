<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$candidateID = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($candidateID > 0) {
    // 1. Fetch Candidate Name before deleting (for the log message)
    $name_query = $conn->prepare("SELECT fullName FROM Candidates WHERE candidateID = ?");
    $name_query->bind_param("i", $candidateID);
    $name_query->execute();
    $candidate = $name_query->get_result()->fetch_assoc();
    $candidateName = $candidate['fullName'] ?? "Unknown Candidate";

    // 2. Start Transaction
    $conn->begin_transaction();

    try {
        // Delete the candidate
        $stmt = $conn->prepare("DELETE FROM Candidates WHERE candidateID = ?");
        $stmt->bind_param("i", $candidateID);
        $stmt->execute();

        // 3. Create the Audit Log Entry
        $adminID = $_SESSION['userID'];
        
        $action_text = "Deleted Candidate: " . $candidateName . " (ID: " . $candidateID . ")";
        $ip = $_SERVER['REMOTE_ADDR'];
        
        $stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress, activityTime) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $adminID, $action_text, $ip);
        $stmt->execute();

        // Commit changes
        $conn->commit();
        header("Location: manage_candidates.php?success=deleted");
        exit();

    } catch (Exception $e) {
        // Rollback if anything goes wrong
        $conn->rollback();
        die("Operation failed: " . $e->getMessage());
    }
} else {
    header("Location: manage_candidates.php?error=invalid_id");
    exit();
}