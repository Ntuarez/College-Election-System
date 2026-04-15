<?php
date_default_timezone_set('Africa/Nairobi');
// Start session and verify authorization 
session_start();
require 'db_connect.php';

if (isset($_SESSION['success'])) {
    echo "<div class='success-msg'>" . $_SESSION['success'] . "</div>";
    unset($_SESSION['success']); // remove after showing once
}

if (isset($_SESSION['error'])) {
    echo "<div class='error-msg'>" . $_SESSION['error'] . "</div>";
    unset($_SESSION['error']);
}

// Prevent unauthorized access 
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'student') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$student_id = $_SESSION['userID'];
$student_name = $_SESSION['name'];
// Fetch active elections from Data Layer 
// 1. Update all elections that have just ended to 'expired'
$currentTime = date('Y-m-d H:i:s');
$conn->query("UPDATE elections SET status='expired' WHERE endDate < '$currentTime' AND status='active'");

// 2. Fetch Active Elections
$active_query = "SELECT * FROM Elections WHERE status = 'active' AND startDate <= '$currentTime' AND endDate > '$currentTime' ORDER BY endDate ASC";
$active_elections = $conn->query($active_query);

// 3. Fetch Scheduled Elections
$scheduled_query = "SELECT * FROM Elections WHERE startDate > '$currentTime' ORDER BY startDate ASC";
$scheduled_elections = $conn->query($scheduled_query);

// 4. Fetch Closed Elections for Results
$closed_query = "SELECT * FROM Elections WHERE status = 'expired' OR status = 'closed' OR endDate <= '$currentTime' ORDER BY endDate DESC LIMIT 5";
$closed_elections = $conn->query($closed_query);
// Set timeout period in seconds (1 hour = 3600 seconds)
$timeout_duration = 3600;

// Check if 'last_activity' is set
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
    <title>Student Dashboard | CES</title>
    <style>
        /* Maintaining Institutional Branding  */
        :root { --primary-green: #2e7d32; --white: #ffffff; }
        body { font-family: 'Segoe UI', sans-serif; margin: 0; background: var(--white); color: var(--primary-green); }
        
        header { 
            background: var(--primary-green); color: var(--white); 
            padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; 
        }
        
        .container { padding: 2rem 5%; max-width: 1200px; margin: 0 auto; }
        .card { border: 1px solid var(--primary-green); border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; }
        
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .election-card { border: 1px solid var(--primary-green); padding: 1rem; border-radius: 8px; text-align: center; }
        .success-msg {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border: 1px solid #2e7d32;
            border-radius: 6px;
            margin: 20px;
            text-align: center;
            font-weight: bold;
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
        
        .btn { 
            background: var(--primary-green); color: var(--white); border: none; 
            padding: 0.8rem 1.5rem; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block;
        }
        .btn-disabled { background: #ccc; cursor: not-allowed; }
    </style>
</head>
<body>

<header>
    <div style="display:flex; align-items:center; gap:15px;">
        <img src="images/logo.png" alt="Logo" style="height:50px; width:50px; border-radius:50%; background:white;">
        <span style="font-weight:bold;">COLLEGE ELECTION SYSTEM</span>
    </div>
    <a href="logout.php" style="color:white; text-decoration:none;">Logout</a>
</header>

<div class="card">
    <h2>Welcome <?php echo htmlspecialchars($student_name); ?>!</h2>
</div>

<div class="rules-card" style="background: #fff8e1; border-left: 5px solid #ffc107; padding: 15px; border-radius: 8px; margin-bottom:20px;">
    <h3 style="margin-top:0;">📋 Voting Rules</h3>
    <ul style="font-size: 0.9rem; padding-left: 20px;">
        <li>Ensure your internet is stable before submitting.</li>
        <li>Candidate manifestos are available for review.</li>
        <li>Any attempt at double-voting will be blocked.</li>
    </ul>
</div>

<div class="container">
    <h3>🟢 Active Elections (Vote Now)</h3>
    <div class="grid">
        <?php if ($active_elections->num_rows > 0): ?>
        <?php while($row = $active_elections->fetch_assoc()): ?>

            <?php
            $checkVote = $conn->prepare("SELECT voteID FROM votes WHERE userID=? AND electionID=?");

            if (!$checkVote) {
                die("Prepare failed: " . $conn->error);
            }

            $checkVote->bind_param("ii", $student_id, $row['electionID']);
            $checkVote->execute();
            $result = $checkVote->get_result();
            $voted = $result->num_rows > 0;
            ?>

            <div class="election-card">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <p style="color: #2e7d32; font-weight: bold;">
                    Ends at: <?php echo date('h:i A', strtotime($row['endDate'])); ?>
                </p>

                <?php if ($voted): ?>
                    <button class="btn btn-disabled" disabled> Already Voted</button>
                <?php else: ?>
                    <a href="voting_page.php?id=<?php echo $row['electionID']; ?>" class="btn">
                        Vote Now
                    </a>
                <?php endif; ?>
            </div>

        <?php endwhile; ?>
    <?php else: echo "<p>No active elections currently.</p>"; endif; ?>
</div>

    <h3>🔵 Scheduled Elections</h3>
    <div class="grid">
        <?php if ($scheduled_elections->num_rows > 0): ?>
            <?php while($row = $scheduled_elections->fetch_assoc()): ?>
                <div class="election-card" style="opacity: 0.7;">
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p>Starts: <?php echo date('M d, h:i A', strtotime($row['startDate'])); ?></p>
                    <a href="view_manifestos.php?id=<?php echo $row['electionID']; ?>" class="btn">
                        View Candidates & Manifestos
                    </a>
                    <p style="color: orange; font-weight: bold;">Preview Only - Voting  Has Not Yet Started</p>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <h3>🔴 Closed Election Results</h3>
    <div class="grid">
        <?php while($row = $closed_elections->fetch_assoc()): 
            $eID = $row['electionID'];
            
            $results_q = "
                SELECT c.fullName, c.photo,COUNT(v.candidateID) as totalVotes
                FROM candidates c
                LEFT JOIN votes v ON c.candidateID = v.candidateID
                WHERE c.electionID = '$eID'
                GROUP BY c.candidateID, c.fullName, c.photo
                ORDER BY totalVotes DESC
            ";

            $results_res = $conn->query($results_q);
            $totalVotes = 0;
            $candidates = [];

            while ($rowData = $results_res->fetch_assoc()) {
                $totalVotes += $rowData['totalVotes'];
                $candidates[] = $rowData;
            }
        ?>
            <div class="election-card" style="background: #f9f9f9; border: 1px dashed #2e7d32;">
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>

                <?php if ($totalVotes > 0): ?>
                    <?php foreach ($candidates as $index => $candidate): 
                        $percentage = ($candidate['totalVotes'] / $totalVotes) * 100;
                        $isWinner = ($index === 0);
                    ?>
                    <div style="
                        display: flex;
                        align-items: center;
                        gap: 12px;
                        background: <?php echo $isWinner ? '#c8e6c9' : '#e8f5e9'; ?>;
                        padding: 12px;
                        border-radius: 6px;
                        margin-bottom:10px;
                        border: <?php echo $isWinner ? '2px solid #2e7d32' : 'none'; ?>
                    ">

                        <!-- Candidate Image -->
                        <img src="uploads/<?php echo htmlspecialchars($candidate['photo'] ?? 'default_profile.png'); ?>" 
                            alt="Candidate Photo"
                            style="
                                width:50px;
                                height:50px;
                                border-radius:50%;
                                object-fit:cover;
                                border:1px solid #ccc;
                            ">

                        <!-- Candidate Info -->
                        <div style="flex:1;">
                            <strong>
                                <?php echo $isWinner ? "🏆 WINNER: " : ""; ?>
                                <?php echo htmlspecialchars($candidate['fullName']); ?>
                            </strong><br>

                            Votes: <?php echo $candidate['totalVotes']; ?><br>
                            Percentage: <?php echo round($percentage, 2); ?>%

                            <!-- Progress Bar -->
                            <div style="background:#ddd; height:10px; border-radius:5px; margin-top:5px;">
                                <div style="width:<?php echo $percentage; ?>%; background:#2e7d32; height:100%; border-radius:5px;"></div>
                            </div>
                        </div>

                    </div>
                    <?php endforeach; ?>

                    <strong>Total Votes Cast: <?php echo $totalVotes; ?></strong>

                <?php else: ?>
                    <div style="background: #e8f5e9; padding: 10px; border-radius: 5px;">
                        No votes cast
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
    setInterval(() => {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-GB', { timeZone: 'Africa/Nairobi' });
        document.getElementById('server-clock').innerHTML = "Current Time: " + timeStr;
    }, 1000);

    function confirmRules() {
        return confirm(
            "ELECTION RULES:\n\n" +
            "1. You have 1 vote per category.\n" +
            "2. Votes cannot be edited after submission.\n" +
            "3. Your activity is logged for security.\n\n" +
            "Do you agree to follow these rules?"
        );
    }

    //Add client-side session timeout warning 
    let timeoutDuration = <?php echo $timeout_duration * 1000; ?>; // Convert to milliseconds
    setTimeout(() => {
        alert("Your session is about to expire. Please save your work.");
    }, timeoutDuration - 60000); // Warn 1 minute before expiration

    setTimeout(() => {
        const msg = document.querySelector('.success-msg');
        if (msg) {
            msg.style.display = 'none';
        }
    }, 3000);    

</script>
    

<footer style="background:var(--primary-green); color:white; text-align:center; padding:2rem; margin-top:5rem;">
    <p>&copy; 2026 College Election System (CES)</p>
</footer>

</body>
</html>