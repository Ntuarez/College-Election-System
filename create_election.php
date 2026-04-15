<?php
date_default_timezone_set('Africa/Nairobi');
session_start();
require 'db_connect.php';

// 1. Verify Admin Access using the correct key 'userID'
if (!isset($_SESSION['userID']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 2. Process the form submission ONLY when it is POSTed
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $startDate = $_POST['startDate'];
    $endDate = $_POST['endDate'];
    $status = 'active';

    // Matches your confirmed table structure: title, description, startDate, endDate, status
    $stmt = $conn->prepare("INSERT INTO elections (title, description, startDate, endDate, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $title, $description, $startDate, $endDate, $status);
    
    if ($stmt->execute()) {
        $election_id = $conn->insert_id; 
        $admin_id = $_SESSION['userID'];
        $ip = $_SERVER['REMOTE_ADDR'];
        $action_desc = "Created new election: " . $title . " (ID: " . $election_id . ")";

        // Record the Audit Log - activityTime is handled by the DB default
        $log_stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $admin_id, $action_desc, $ip);
        $log_stmt->execute();

        // Redirect with a success flag
        header("Location: admin_dashboard.php?success=1");
        exit();
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Election | CES Admin</title>
    <style>
        :root { --primary-green: #2e7d32; --white: #ffffff; --bg: #f4f4f4; --dark: #333; }
        
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin: 0; color: var(--dark); }
        
        header { 
            background: var(--primary-green); color: var(--white); 
            padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; 
        }

        .container { padding: 3rem 5%; max-width: 600px; margin: 0 auto; }
        
        .card { 
            background: var(--white); padding: 2.5rem; border-radius: 12px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-top: 5px solid var(--primary-green);
        }

        h2 { margin-top: 0; color: var(--primary-green); border-bottom: 2px solid #eee; padding-bottom: 10px; }

        .form-group { margin-bottom: 1.5rem; }
        
        label { display: block; margin-bottom: 0.5rem; font-weight: bold; font-size: 0.9rem; }
        
        input[type="text"], 
        input[type="datetime-local"], 
        textarea { 
            width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 6px; 
            box-sizing: border-box; font-size: 1rem; 
        }

        textarea { resize: vertical; }

        .btn { 
            background: var(--primary-green); color: var(--white); border: none; 
            padding: 1rem; border-radius: 6px; cursor: pointer; width: 100%; 
            font-size: 1.1rem; font-weight: bold; transition: background 0.3s;
        }

        .btn:hover { background: #1b5e20; }

        .back-link { display: block; text-align: center; margin-top: 1.5rem; text-decoration: none; color: #666; font-size: 0.9rem; }
        .back-link:hover { color: var(--primary-green); }

        .info-box { 
            background: #e8f5e9; border-left: 4px solid var(--primary-green); 
            padding: 10px; margin-bottom: 20px; font-size: 0.85rem; 
        }
    </style>
</head>
<body>

<header>
    <div style="display:flex; align-items:center; gap:15px;">
        <img src="images/logo.png" alt="Logo" style="height:40px; width:40px; border-radius:50%; background:white;">
        <span style="font-weight:bold;">CES ADMINISTRATION</span>
    </div>
    <a href="logout.php" style="color:white; text-decoration:none;">Logout</a>
</header>

<div class="container">
    <div class="card">
        <h2>Launch New Election</h2>
        
        <div class="info-box">
            <strong>Requirement:</strong> Voting period must be between 10 and 12 hours total.
        </div>

        <form action="create_election.php" method="POST">
            <div class="form-group">
                <label for="title">Election Title</label>
                <input type="text" id="title" name="title" required>
            </div>

            <div class="form-group">
                <label for="description">Description / Rules (One per line)</label>
                <textarea id="description" name="description" rows="5" placeholder="Rule 1&#10;Rule 2&#10;Rule 3..."></textarea>
            </div>

            <div class="form-group">
                <label for="startDate">Start Date & Time</label>
                <input type="datetime-local" id="startDate" name="startDate" required>
            </div>

            <div class="form-group">
                <label for="endDate">End Date & Time</label>
                <input type="datetime-local" id="endDate" name="endDate" required>
            </div>

            <button type="submit" class="btn">Create Election</button>
        </form>

        <a href="admin_dashboard.php" class="back-link">&larr; Return to Dashboard</a>
    </div>
</div>

<script>
document.querySelector('form').onsubmit = function(e) {
    const start = new Date(document.getElementById('startDate').value);
    const end = new Date(document.getElementById('endDate').value);
    
    // Calculate difference in hours
    const diffInMs = end - start;
    const diffInHours = diffInMs / (1000 * 60 * 60);

    if (diffInHours < 10 || diffInHours > 12) {
        e.preventDefault(); // Stop form from submitting
        alert("The voting period must be between 10 and 12 hours. Current duration: " + diffInHours.toFixed(2) + " hours.");
        return false;
    }
    return true;
};
</script>

</body>
</html>