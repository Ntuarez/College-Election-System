<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

// 1. Security: Only Admins can view detailed tally reports
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$electionID = $_GET['id'] ?? 0;

// 2. Fetch Election Meta Data
$election_query = $conn->prepare("SELECT title, startDate, endDate, status FROM Elections WHERE electionID = ?");
$election_query->bind_param("i", $electionID);
$election_query->execute();
$election = $election_query->get_result()->fetch_assoc();

if (!$election) {
    die("Error: Election not found.");
}

// 3. Fetch Tally Data
$tally_query = $conn->prepare("
    SELECT fullName, votesCount, photo 
    FROM Candidates 
    WHERE electionID = ? 
    ORDER BY votesCount DESC
");

if (!$tally_query) {
    die("Query Preparation Failed: " . $conn->error);
}

$tally_query->bind_param("i", $electionID);
$tally_query->execute();
$results = $tally_query->get_result();

// 4. Calculate Total Votes for Percentages
$total_votes_query = $conn->prepare("SELECT SUM(votesCount) as total FROM Candidates WHERE electionID = ?");
$total_votes_query->bind_param("i", $electionID);
$total_votes_query->execute();
$total_sum = $total_votes_query->get_result()->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Election Report | <?php echo htmlspecialchars($election['title']); ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fff; color: #333; margin: 0; padding: 40px; }
        .report-header { text-align: center; border-bottom: 2px solid #2e7d32; padding-bottom: 20px; margin-bottom: 30px; }
        .logo { height: 80px; margin-bottom: 10px; }
        
        .meta-info { display: flex; justify-content: space-between; margin-bottom: 40px; font-size: 0.9rem; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f4f4f4; padding: 15px; text-align: left; border-bottom: 2px solid #ddd; }
        td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: middle; }
        
        .candidate-img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; margin-right: 15px; border: 1px solid #ddd; }
        .percentage-bar { background: #eee; border-radius: 4px; height: 12px; width: 100%; position: relative; margin-top: 5px; }
        .bar-fill { background: #2e7d32; height: 100%; border-radius: 4px; }
        
        .no-print { margin-top: 30px; display: flex; gap: 10px; justify-content: center; }
        .btn { padding: 10px 20px; text-decoration: none; color: #fff; background: #2e7d32; border-radius: 4px; font-weight: bold; cursor: pointer; border: none; }
        .btn-secondary { background: #555; }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }

        .winner-row {
            background: #e8f5e9;
            border-left: 5px solid #2e7d32;
        }

        .winner-badge {
            color: #2e7d32;
            font-weight: bold;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<div class="report-header">
    <img src="images/logo.png" alt="Institutional Logo" class="logo">
    <h1>OFFICIAL ELECTION TALLY REPORT</h1>
    <h2><?php echo htmlspecialchars($election['title']); ?></h2>
</div>

<div class="meta-info">
    <div>
        <strong>Status:</strong> <?php echo strtoupper($election['status']); ?><br>
        <strong>Total Votes Cast:</strong> <?php echo $total_sum; ?>
    </div>
    <div style="text-align: right;">
        <strong>Start Date:</strong> <?php echo $election['startDate']; ?><br>
        <strong>End Date:</strong> <?php echo $election['endDate']; ?>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>Candidate Details</th>
            <th>Tally</th>
            <th>Percentage</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($total_sum > 0): 
           $winnerShown = false;?>
            <?php while($row = $results->fetch_assoc()): 
                $percentage = ($row['votesCount'] / $total_sum) * 100;
                
                $iswinner = !$winnerShown;
                if (!$winnerShown) {
                    $winnerShown = true;
                }
            ?>
            <tr class="<?php echo $isWinner ? 'winner-row' : ''; ?>">
                <td style="display: flex; align-items: center;">
                    <img src="uploads/<?php echo htmlspecialchars($row['photo'] ?? 'default.png'); ?>" class="candidate-img" alt="Photo">
                    <div>
                        <strong><?php echo htmlspecialchars($row['fullName']); ?></strong>
                    </div>
                </td>
                <td><strong><?php echo $row['votesCount']; ?></strong> Votes</td>
                <td style="width: 30%;">
                    <div><?php echo round($percentage, 2); ?>%</div>
                    <div class="percentage-bar">
                        <div class="bar-fill" style="width: <?php echo $percentage; ?>%;"></div>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="3" style="text-align: center; padding: 40px;">No votes have been recorded for this election.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="no-print">
    <button onclick="window.print();" class="btn">Print PDF Report</button>
    <a href="admin_dashboard.php" class="btn btn-secondary">Return to Dashboard</a>
</div>

<footer style="margin-top: 50px; text-align: center; font-size: 0.8rem; color: #777;">
    Report Generated on <?php echo date('Y-m-d H:i:s'); ?> | College Election System Audit.
</footer>

</body>
</html>