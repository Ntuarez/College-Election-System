<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

// Security: Only Admins can search user databases
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$search = isset($_GET['query']) ? trim($_GET['query']) : '';
$users = [];

if (!empty($search)) {
    // Search by Name or Registration Number
    $stmt = $conn->prepare("SELECT userID, fullName, registrationNo, email FROM Users WHERE (fullName LIKE ? OR registrationNo LIKE ?) AND role = 'student' LIMIT 10");
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $users = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Search | CES</title>
    <style>
        :root { --primary: #2e7d32; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f4f4; padding: 20px; }
        .search-box { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
        input[type="text"] { width: 70%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 4px; cursor: pointer; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
        .action-btn { background: #1976d2; color: white; text-decoration: none; padding: 5px 10px; border-radius: 3px; font-size: 0.8rem; }
    </style>
</head>
<body>

<div class="search-box">
    <h2>Student Search Tool</h2>
    <form action="search_users.php" method="GET">
        <input type="text" name="query" placeholder="Enter name or Reg No..." value="<?php echo htmlspecialchars($search); ?>" required>
        <button type="submit" class="btn">Search</button>
    </form>

    <?php if (!empty($search)): ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Reg No</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users && $users->num_rows > 0): ?>
                    <?php while($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['fullName']); ?></td>
                        <td><?php echo htmlspecialchars($user['registrationNo']); ?></td>
                        <td>
                            <a href="manage_candidates.php?userID=<?php echo $user['userID']; ?>" class="action-btn">Select as Candidate</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3">No students found matching "<?php echo htmlspecialchars($search); ?>"</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div style="margin-top: 20px; text-align: center;">
        <a href="admin_dashboard.php" style="color: var(--primary); text-decoration: none;">&larr; Back to Dashboard</a>
    </div>
</div>

</body>
</html>