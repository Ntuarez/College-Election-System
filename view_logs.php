<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

// Security: Only Admins can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Base query using your auditlog table
$sql = "SELECT a.*, u.fullName 
        FROM auditlog a 
        LEFT JOIN Users u ON a.userID = u.userID WHERE 1=1";

$params = [];
$types = "";

// Filter by Action/Name
if (!empty($searchTerm)) {
    $sql .= " AND (a.action LIKE ? OR u.fullName LIKE ?)";
    $params[] = "%$searchTerm%";
    $params[] = "%$searchTerm%";
    $types .= "ss";
}

// Filter by Date Range using activityTime
if (!empty($startDate) && !empty($endDate)) {
    $sql .= " AND a.activityTime BETWEEN ? AND ?";
    $params[] = $startDate . " 00:00:00";
    $params[] = $endDate . " 23:59:59";
    $types .= "ss";
}

$sql .= " ORDER BY a.activityTime DESC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$logs = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Filtered Audit Logs | CES</title>
    <style>
        :root { --primary: #2e7d32; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 1100px; margin: 0 auto; background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .filter-grid { display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; margin-bottom: 25px; align-items: end; }
        input { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-search { background: var(--primary); color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eee; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ddd; font-size: 0.9rem; }
        .loader {
            width: 14px;
            height: 14px;
            border: 2px solid #FFF;
            border-bottom-color: transparent;
            border-radius: 50%;
            display: inline-block;
            box-sizing: border-box;
            animation: rotation 1s linear infinite;
        }

        @keyframes rotation {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Disable button appearance when loading */
        .btn-loading {
            opacity: 0.7;
            cursor: not-allowed;
        }

    </style>
</head>
<body>

<div class="container">
    <h2>Audit Trail & Time Filtering</h2>
    
    <form method="GET" action="view_logs.php" class="filter-grid">
        <div>
            <label><small>Search Action/User</small></label><br>
            <input type="text" name="search" style="width:90%" placeholder="e.g. Disqualified" value="<?php echo htmlspecialchars($searchTerm); ?>">
        </div>
        <div>
            <label><small>Start Date</small></label><br>
            <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
        </div>
        <div>
            <label><small>End Date</small></label><br>
            <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
        </div>
        <button type="submit" class="btn-search">Filter</button>
        <button type="button" id="exportBtn" onclick="exportCSV()" class="btn-search" style="background:#555; display: flex; align-items: center; gap: 8px;">
            <span id="spinner" style="display: none;" class="loader"></span>
            <span id="btnText">Export CSV</span>
        </button>
    
        <?php if (!empty($searchTerm)): ?>
            <a href="view_logs.php" style="padding:10px; text-decoration:none; color:#666;">Clear</a>
        <?php endif; ?>
    
    </form>

    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User</th>
                <th>Action Performed</th>
                <th>IP Address</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $logs->fetch_assoc()): ?>
            <tr>
                <td style="font-family:monospace;"><?php echo $row['activityTime']; ?></td>
                <td><?php echo htmlspecialchars($row['fullName'] ?? 'System'); ?></td>
                <td><?php echo htmlspecialchars($row['action']); ?></td>
                <td><?php echo htmlspecialchars($row['ipAddress']); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
    function exportCSV() {
    const btn = document.getElementById('exportBtn');
    const spinner = document.getElementById('spinner');
    const btnText = document.getElementById('btnText');

    // 1. Show Loading State
    btn.classList.add('btn-loading');
    btn.disabled = true;
    spinner.style.display = 'inline-block';
    btnText.innerText = 'Generating...';

    // 2. Get current filter values
    let search = document.querySelector('input[name="search"]').value;
    let start = document.querySelector('input[name="start_date"]').value;
    let end = document.querySelector('input[name="end_date"]').value;
    
    // 3. Trigger the download
    window.location.href = `export_logs.php?search=${search}&start_date=${start}&end_date=${end}`;

    // 4. Reset button after a 3-second delay
    setTimeout(() => {
        btn.classList.remove('btn-loading');
        btn.disabled = false;
        spinner.style.display = 'none';
        btnText.innerText = 'Export CSV';
    }, 3000);
}
</script>

</body>
</html>