<?php
require 'db_connect.php';

$electionID = $_GET['id'] ?? 0;

// Fetch election info
$election = $conn->query("SELECT title FROM elections WHERE electionID = '$electionID'")->fetch_assoc();

// Fetch candidates
$candidates = $conn->query("SELECT fullName, manifesto, photo FROM candidates WHERE electionID = '$electionID'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Candidate Manifestos</title>
    <style>
        body { font-family: Arial; padding: 30px; }
        .card {
            border: 1px solid #2e7d32;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
        }
        .card img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
        }
        h2 { color: #2e7d32; }
    </style>
</head>
<body>

<h2><?php echo htmlspecialchars($election['title']); ?> - Candidate Manifestos</h2>

<?php if ($candidates->num_rows > 0): ?>
    <?php while($row = $candidates->fetch_assoc()): ?>
        <div class="card">
            <img src="uploads/<?php echo $row['photo']; ?>">
            <div>
                <strong><?php echo htmlspecialchars($row['fullName']); ?></strong>
                <p><?php echo nl2br(htmlspecialchars(stripslashes($row['manifesto']))); ?></p>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p>No candidates available.</p>
<?php endif; ?>

</body>
</html>