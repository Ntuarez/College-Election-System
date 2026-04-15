<?php
date_default_timezone_set('Africa/Nairobi');
session_start();
require 'db_connect.php';

// Security: Only Admins can export system data
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit("Unauthorized");
}

$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// 1. Build the same query used in view_logs.php
$sql = "SELECT a.activityTime, u.fullName, a.action, a.ipAddress 
        FROM auditlog a 
        LEFT JOIN Users u ON a.userID = u.userID WHERE 1=1";

$params = [];
$types = "";

if (!empty($searchTerm)) {
    $sql .= " AND (a.action LIKE ? OR u.fullName LIKE ?)";
    $params[] = "%$searchTerm%"; $params[] = "%$searchTerm%";
    $types .= "ss";
}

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
$result = $stmt->get_result();

// 2. Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=AuditLogs_Export_' . date('Y-m-d') . '.csv');

// 3. Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// 4. Output the column headings
fputcsv($output, array('Timestamp', 'User', 'Action Performed', 'IP Address'));

// 5. Loop through the rows and output them
while ($row = $result->fetch_assoc()) {
    fputcsv($output, array(
        $row['activityTime'],
        $row['fullName'] ?? 'System',
        $row['action'],
        $row['ipAddress']
    ));
}

fclose($output);
exit();