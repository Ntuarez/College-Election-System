<?php
date_default_timezone_set('Africa/Nairobi');
// Start session and verify admin authorization 
session_start();
require 'db_connect.php';

// Security Gatekeeper: Prevent unauthorized access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$admin_name = $_SESSION['name'] ?? 'Admin'; // Fallback name if session variable is missing

// 1. DATA LOGIC: Count Total Logs Recorded Today
$today = date('Y-m-d');
$count_query = $conn->prepare("SELECT COUNT(*) as total FROM auditlog WHERE DATE(activityTime) = ?");
$count_query->bind_param("s", $today);
$count_query->execute();
$log_count = $count_query->get_result()->fetch_assoc()['total'];

// 2. DATA LOGIC: Fetch general system stats
$total_users = $conn->query("SELECT COUNT(*) as count FROM Users WHERE role = 'student'")->fetch_assoc()['count'];
$active_elections_count = $conn->query("SELECT COUNT(*) as count FROM Elections WHERE status = 'active'")->fetch_assoc()['count'];
$total_votes = $conn->query("SELECT COUNT(*) as count FROM Votes")->fetch_assoc()['count'];

// 3. DATA LOGIC: Fetch Elections for the Live Tally Table
$query = "
SELECT *,
CASE 
    WHEN NOW() < startDate THEN 'scheduled'
    WHEN NOW() BETWEEN startDate AND endDate THEN 'active'
    WHEN NOW() > endDate THEN 'closed'
END AS computed_status
FROM Elections
ORDER BY startDate DESC
";

$conn->query("
UPDATE Elections 
SET status = 'closed' 
WHERE endDate < NOW() 
AND status != 'closed'
");


$elections_list = $conn->query($query);

if (isset($_POST['create_election'])) {
    // ... your insertion logic ...
    if ($stmt->execute()) {
        $success_msg = "Success! The election has been created and is now active.";
    }
}

if (isset($_POST['delete_election'])) {
    $electionID = $_POST['electionID']; // This ID should come from a hidden input in your form

    // Prepare the SQL DELETE statement
    $stmt = $conn->prepare("DELETE FROM Elections WHERE electionID = ?");
    $stmt->bind_param("i", $electionID);

    if ($stmt->execute()) {
        // Success: The election record is now gone from the database
        $success_msg = "Election deleted successfully.";
        
        // OPTIONAL: Record the action in the audit log manually since it's a critical action
        $adminID = $_SESSION['userID'];
        $action = "Admin deleted Election ID: " . $electionID;
        $ip = $_SERVER['REMOTE_ADDR'];
        $log_stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $adminID, $action, $ip);
        $log_stmt->execute();
    } else {
        // Failure: Likely a foreign key constraint (e.g., candidates are still linked to this election)
        die("Error deleting record: " . $conn->error);
    }
}
$timeout_duration = 3600;
if (isset($_SESSION['last_activity'])) {
    // Calculate the session's "age"
    $elapsed_time = time() - $_SESSION['last_activity'];
    
    if ($elapsed_time >= $timeout_duration) {
        // Session has expired
        session_unset();
        session_destroy();
        header("Location: index.php?error=timeout");
        exit();
    }
}

// Update last activity time stamp
$_SESSION['last_activity'] = time();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Control Panel | CES</title>
    <style>
        /* Restoring original institutional branding (SDS 931) */
        :root { 
            --primary-green: #2e7d32; 
            --white: #ffffff; 
            --bg: #f4f4f4; 
            --danger: #d32f2f; 
            --blue: #2b6cb0; 
            --orange: #f57c00; 
        }

        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            background: var(--bg); 
            color: #333; 
            line-height: 1.6;
        }
        
        header { 
            background: var(--primary-green); 
            color: var(--white); 
            padding: 1.2rem 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .header-logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-logo-section img {
            height: 50px;
            width: 50px;
            border-radius: 50%;
            background: white;
            padding: 2px;
        }
        
        .container { 
            padding: 2.5rem 5%; 
            max-width: 1200px; 
            margin: 0 auto; 
        }
        
        /* Stats Grid Layout */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
            gap: 25px; 
            margin-bottom: 40px; 
        }

        .stat-card { 
            background: var(--white); 
            padding: 2rem; 
            border-radius: 12px; 
            text-align: center; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05); 
            border-bottom: 4px solid var(--primary-green);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card p { 
            margin: 0; 
            color: #777; 
            font-size: 0.9rem; 
            text-transform: uppercase; 
            font-weight: 600;
        }

        .stat-card h3 { 
            color: var(--primary-green); 
            margin: 15px 0 0; 
            font-size: 2.5rem; 
        }
        
        /* Card & Grid Styling */
        .card { 
            background: var(--white); 
            border-radius: 10px; 
            padding: 2.5rem; 
            margin-bottom: 2.5rem; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.08); 
        }

        .management-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 25px; 
            margin-top: 20px;
        }

        .tool-box {
            border: 1px solid #eee;
            padding: 25px;
            border-radius: 10px;
            background: #fafafa;
        }
        
        /* Table Styling */
        .table-container {
            overflow-x: auto;
            margin-top: 25px;
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
        }

        th { 
            text-align: left; 
            padding: 15px; 
            background: #f1f1f1; 
            border-bottom: 2px solid #ddd;
            color: #555;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        td { 
            padding: 15px; 
            border-bottom: 1px solid #eee; 
            vertical-align: middle;
        }

        /* Buttons */
        .btn { 
            background: var(--primary-green); 
            color: var(--white); 
            border: none; 
            padding: 0.8rem 1.5rem; 
            border-radius: 5px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-block; 
            font-weight: bold; 
            font-size: 0.9rem;
            transition: background 0.3s ease;
        }

        .btn:hover { opacity: 0.9; }

        .btn-tally { background: var(--blue); }
        .btn-close { background: var(--orange); margin-left: 5px; }
        .btn-danger { color: var(--danger); text-decoration: none; font-weight: bold; margin-left: 15px; }
        .btn-logout { 
            color: white; 
            text-decoration: none; 
            border: 1.5px solid white; 
            padding: 8px 18px; 
            border-radius: 5px; 
            font-weight: 600;
        }

        .status-badge { 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 0.75rem; 
            font-weight: 700; 
        }
        .status-scheduled { 
            background: #e3f2fd; 
            color: #1976d2; 
            border: 1px solid #bbdefb;
        }
        .status-active { background: #e8f5e9; color: #2e7d32; }
        .status-closed { background: #ffebee; color: #c62828; }

        footer { 
            text-align: center; 
            padding: 3rem; 
            color: #888; 
            font-size: 0.9rem;
            background: white;
            border-top: 1px solid #eee;
        }

        .alert {
            animation: fadeIn 0.5s ease-in-out;
        }

        .error-msg {
            background: #ffebee;
            color: #d32f2f;
            padding: 15px;
            border: 1px solid #d32f2f;
            border-radius: 6px;
            margin: 20px;
            text-align: center;
            font-weight: bold;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<header>
<?php if (isset($_GET['error'])): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 15px; margin-bottom: 20px; border-radius: 5px; border: 1px solid #f5c6cb;">
        <strong>Error:</strong> 
        <?php 
            if ($_GET['error'] == 'past_date') echo "You cannot start an election in the past.";
            if ($_GET['error'] == 'invalid_duration') echo "Election must be between 10 and 12 hours. Your input was " . ($_GET['actual'] ?? 'unknown') . " hours.";
            if ($_GET['error'] == 'db_fail') echo "System error. Please contact the developer.";
        ?>
    </div>
<?php endif; ?>

<?php if (isset($success_msg)): ?>
    <div class="alert success"><?php echo $success_msg; ?></div>
<?php endif; ?>

    <div class="header-logo-section">
        <img src="images/logo.png" alt="CES Logo">
        <span style="font-size: 1.4rem; letter-spacing: 1px;"><strong>CES ADMIN PANEL</strong></span>
    </div>
    <div>
        <span style="margin-right: 15px;">Welcome, <strong><?php echo htmlspecialchars($admin_name); ?></strong></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</header>

<div class="container">
    
    <div class="stats-grid">
        <div class="stat-card">
            <p>Logs Recorded Today</p>
            <h3><?php echo $log_count; ?></h3>
        </div>
        <div class="stat-card">
            <p>Registered Students</p>
            <h3><?php echo $total_users; ?></h3>
        </div>
        <div class="stat-card">
            <p>Active Elections</p>
            <h3><?php echo $active_elections_count; ?></h3>
        </div>
        <div class="stat-card">
            <p>Total Votes Cast</p>
            <h3><?php echo $total_votes; ?></h3>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0; color:var(--primary-green); border-bottom: 2px solid #f0f0f0; padding-bottom: 15px;">Election Management</h2>
        <div class="management-grid">
            <div class="tool-box">
                <h4>Quick Actions</h4>
                <p style="color:#666; font-size: 0.9rem;">Set up new voting windows or add candidates to existing elections.</p>
                <a href="create_election.php" class="btn">New Election</a>
                <a href="manage_candidates.php" class="btn" style="background:#444; margin-left: 10px;">Manage Candidates</a>
            </div>
            
            <div class="tool-box">
                <h4>System Audit</h4>
                <p style="color:#666; font-size: 0.9rem;">Review the 10-12 hour voting logs or search for specific student records.</p>
                <a href="view_logs.php" class="btn" style="background:#2e7d32;">View Audit Trail</a>
                <a href="search_users.php" class="btn" style="background:#555; margin-left: 10px;">Search Users</a>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0; color:var(--blue); border-bottom: 2px solid #f0f0f0; padding-bottom: 15px;">Live Election Tally</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Election Title</th>
                        <th>Current Status</th>
                        <th>Time Until Start/End</th> <th>Available Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($election = $elections_list->fetch_assoc()): ?>
                    <tr>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($election['title']); ?></td>
                        <td>
                            <?php
                                $now = new DateTime();
                                $start = new DateTime($election['startDate']);
                                $end = new DateTime($election['endDate']);
                                
                                if ($now < $start) { $c_status = 'scheduled'; $label = 'SCHEDULED'; }
                                elseif ($now > $end || $election['status'] == 'closed') { $c_status = 'closed'; $label = 'CLOSED'; }
                                else { $c_status = 'active'; $label = 'ACTIVE'; }
                            ?>
                            <span class="status-badge <?php echo 'status-'.$c_status; ?>"><?php echo $label; ?></span>
                        </td>
                        
                        <td>
                            <?php
                                if ($now < $start) {
                                    echo "Starts in: " . $now->diff($start)->format('%h h, %i m');
                                } elseif ($c_status == 'active') {
                                    echo "Ends in: " . $now->diff($end)->format('%h h, %i m');
                                } else {
                                    echo "Finished";
                                }
                            ?>
                        </td>

                        <td>
                            <a href="results.php?id=<?php echo $election['electionID']; ?>" class="btn btn-tally">Results Tally</a>
                            <?php if($c_status == 'active'): ?>
                                <a href="close_election.php?id=<?php echo $election['electionID']; ?>" class="btn btn-close">Close Window</a>
                            <?php endif; ?>
                            <a href="delete_election.php?id=<?php echo $election['electionID']; ?>" class="btn-danger">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="container" style="margin-top: 30px;">
    <h2 style="color: #333; border-bottom: 2px solid #2e7d32; padding-bottom: 10px;">System Audit Logs</h2>
    
    <table style="width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <thead>
            <tr style="background: #f4f4f4; text-align: left;">
                <th style="padding: 12px; border: 1px solid #ddd;">Time</th>
                <th style="padding: 12px; border: 1px solid #ddd;">Name</th>
                <th style="padding: 12px; border: 1px solid #ddd;">Action</th>
                <th style="padding: 12px; border: 1px solid #ddd;">IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $logs = $conn->query("SELECT a.*, u.fullName 
                                  FROM auditlog a 
                                  JOIN Users u ON a.userID = u.userID 
                                  ORDER BY a.logID DESC LIMIT 10");

            if ($logs && $logs->num_rows > 0) {
                while($l = $logs->fetch_assoc()) {
                    echo "<tr>
                            <td style='padding: 10px; border: 1px solid #ddd; font-size: 0.85rem;'>{$l['activityTime']}</td>
                            <td style='padding: 10px; border: 1px solid #ddd;'><strong>{$l['fullName']}</strong></td>
                            <td style='padding: 10px; border: 1px solid #ddd;'>{$l['action']}</td>
                            <td style='padding: 10px; border: 1px solid #ddd; font-family: monospace;'>{$l['ipAddress']}</td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='4' style='text-align:center; padding: 20px;'>No activity logs found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script>
    // Optional: Add JavaScript for confirmation on delete actions
    document.querySelectorAll('.btn-danger').forEach(button => {
        button.addEventListener('click', function(event) {
            if (!confirm('Are you sure you want to delete this election? This action cannot be undone.')) {
                event.preventDefault();
            }
        });
    });
        let timeoutDuration = <?php echo $timeout_duration * 1000; ?>; // Convert to milliseconds
    setTimeout(() => {
        alert("Your session is about to expire. Please save your work.");
    }, timeoutDuration - 60000); // Warn 1 minute before expiration
</script>

<footer>
    <p>&copy; 2026 College Election System | Online Student Voting Platform</p>
</footer>

</body>
</html>