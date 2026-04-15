<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $conn->real_escape_string($_POST['title']);
    $desc = $conn->real_escape_string($_POST['description']);
    
    $start = new DateTime($_POST['startDate']);
    $end = new DateTime($_POST['endDate']);
    $now = new DateTime();

    // 1. Check if Start Date is in the past
    if ($start < $now) {
        header("Location: admin_dashboard.php?error=past_date");
        exit();
    }

    // 2. Check the 10-12 hour rule
    $interval = $start->diff($end);
    $hours = $interval->h + ($interval->days * 24);

    if ($hours < 10 || $hours > 12) {
        header("Location: admin_dashboard.php?error=invalid_duration&actual=" . $hours);
        exit();
    }

    $startStr = $start->format('Y-m-d H:i:s');
    $endStr = $end->format('Y-m-d H:i:s');

    // 3. Database Insertion (using verified startTime/endTime columns)
    $sql = "INSERT INTO Elections (title, description, startDate, endDate, status) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("SQL Error: " . $conn->error);
    }
    $status = "active";
    $stmt->bind_param("sssss", $title, $desc, $startStr, $endStr, $status);
    
    if ($stmt->execute()) {
        $new_id = $conn->insert_id; // Get the ID of the newly created election
        $admin_id = $_SESSION['userID'];
        
        // Log to AuditLog
        $log_stmt = $conn->prepare("INSERT INTO AuditLog (userID, action) VALUES (?, ?)");
        $action_text = "Created Election ID: " . $new_id . " - " . $title; 
        $log_stmt->bind_param("is", $_SESSION['userID'], $action_text);
        $log_stmt->execute();

        header("Location: admin_dashboard.php?success=election_created");
        exit();
    } else {
        header("Location: admin_dashboard.php?error=db_fail");
        exit();
    }
}
?>