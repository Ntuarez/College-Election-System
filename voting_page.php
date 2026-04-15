<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

// 1. Security & Session Check
if (!isset($_SESSION['userID']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit();
}

$electionID = isset($_GET['id']) ? intval($_GET['id']) : 0;
$studentID = $_SESSION['userID'];

// 2. Timing & Eligibility Check 
$election_query = $conn->prepare("SELECT * FROM Elections WHERE electionID = ? AND status = 'active'");
$election_query->bind_param("i", $electionID);
$election_query->execute();
$election = $election_query->get_result()->fetch_assoc();

if (!$election) {
    die("Election not found or inactive.");
}

$now = new DateTime();
$start = new DateTime($election['startDate']);
$end = new DateTime($election['endDate']);

if ($now < $start) { die("Voting has not started yet. Starts at: " . $election['startDate']); }
if ($now > $end) { die("Voting for this election has ended."); }

// 3. Check if already voted (Prevents duplicate entry errors)
$check_vote = $conn->prepare("SELECT voteID FROM Votes WHERE userID = ? AND electionID = ?");
$check_vote->bind_param("ii", $studentID, $electionID);
$check_vote->execute();
if ($check_vote->get_result()->num_rows > 0) {
    header("Location: dashboard.php?error=already_voted");
    exit();
}

// 4. Handle Vote Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cast_vote'])) {
    $candidateID = intval($_POST['candidateID']);

    // Atomic Transaction: Record Vote + Increment Candidate Count
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO Votes (userID, candidateID, electionID) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $studentID, $candidateID, $electionID);
        $stmt->execute();

        $update = $conn->prepare("UPDATE Candidates SET votesCount = votesCount + 1 WHERE candidateID = ?");
        $update->bind_param("i", $candidateID);
        $update->execute();

        $conn->commit();
    
        $ip = $_SERVER['REMOTE_ADDR']; // Captures the voter's IP address
        $studentID = $_SESSION['userID'];
        $log_msg = "Cast a vote in Election ID: " . $electionID;
        
        $log_stmt = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $studentID, $log_msg, $ip);
        $log_stmt->execute();   
        
        $_SESSION['success'] = "You have voted successfully!";
        header("Location: dashboard.php");

        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Voting failed. Please try again.";
    }
}

// 5. Fetch Candidates for this Election
$candidates_query = $conn->prepare("SELECT candidateID, fullName, manifesto, photo FROM Candidates WHERE electionID = ?");

if (!$candidates_query) {
    die("Query Failed: " . $conn->error);
}

$candidates_query->bind_param("i", $electionID);
$candidates_query->execute();
$candidates = $candidates_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cast Your Vote | CES</title>
    <style>
        :root { --primary: #2e7d32; --white: #ffffff; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f4f4; margin: 0; }
        header { background: var(--primary); color: white; padding: 1.5rem 5%; text-align: center; }
        .container { padding: 2rem 5%; max-width: 800px; margin: 0 auto; }
        .candidate-card { background: white; margin-bottom: 1rem; padding: 1.5rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border: 1px solid #ddd; }
        .candidate-info h3 { margin: 0; color: var(--primary); }
        .manifesto { font-style: italic; color: #666; font-size: 0.9rem; }
        .vote-btn { background: var(--primary); color: white; border: none; padding: 0.8rem 1.5rem; border-radius: 4px; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>

<header>
    <h1><?php echo htmlspecialchars($election['title']); ?></h1>
    <p>Closes at: <?php echo $election['endDate']; ?></p>
</header>

<div class="container">
    <?php while($row = $candidates->fetch_assoc()): ?>
        <div class="candidate-card">
            <div style="display: flex; align-items: center; gap: 20px;">
                <img src="uploads/<?php echo htmlspecialchars($row['photo']); ?>" 
                     style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary);">
                <div class="candidate-info">
                    <h3><?php echo htmlspecialchars($row['fullName']); ?></h3>
                    <p class="manifesto">"<?php echo htmlspecialchars($row['manifesto']); ?>"</p>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="candidateID" value="<?php echo $row['candidateID']; ?>">
                <button type="submit" name="cast_vote" class="vote-btn" 
                        onclick="return confirm('Vote for <?php echo htmlspecialchars($row['fullName']); ?>?');">
                    Vote
                </button>
            </form>
        </div>
    <?php endwhile; ?>
</div>

</body>
</html>