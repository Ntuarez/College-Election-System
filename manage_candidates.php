<?php
session_start();
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

$target_dir = "Uploads/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $electionID = $_POST['electionID'];
    $studentID = $_POST['studentID']; // This is the ID from your dropdown
    $manifesto = $conn->real_escape_string($_POST['manifesto']);
    
    // NEW: Fetch the actual name of the student using the studentID
    $user_query = $conn->prepare("SELECT fullName FROM Users WHERE userID = ?");
    $user_query->bind_param("i", $studentID);
    $user_query->execute();
    $user_result = $user_query->get_result();
    $user_data = $user_result->fetch_assoc();

    if (!$user_data) {
        die("Error: Student not found in the database.");
    }

    $studentName = $user_data['fullName']; // Now $studentName is defined!

    // File Upload Logic
    $target_dir = "Uploads/";
    $file_name = time() . "_" . basename($_FILES["photo"]["name"]);
    $target_file = $target_dir . $file_name;

    if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
    
        $stmt = $conn->prepare("INSERT INTO candidates (electionID, fullName, manifesto, photo) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $electionID, $studentName, $manifesto, $file_name);
    
        if ($stmt->execute()) {
            // AUDIT LOG
            $adminID = $_SESSION['userID']; // logged in admin
            $action = "Registered candidate: " . $studentName;
            $ip = $_SERVER['REMOTE_ADDR'];

            $log = $conn->prepare("INSERT INTO auditlog (userID, action, ipAddress, activityTime) VALUES (?, ?, ?, NOW())");
            $log->bind_param("iss", $adminID, $action, $ip);
            $log->execute();

            header("Location: manage_candidates.php?success=registered");
            exit();
        } else {
            die("Insert Failed: " . $stmt->error);
        }
    } 
}

$elections = $conn->query("SELECT electionID, title FROM Elections WHERE status = 'active'");

if (!$elections) {
    die("Query Failed: " . $conn->error);
}

$students = $conn->query("SELECT userID, fullName, registrationNo FROM Users WHERE role = 'student'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Candidates | CES</title>
    <style>
        :root { --primary: #2e7d32; --white: #ffffff; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f4f4; margin: 0; }
        header { background: var(--primary); color: white; padding: 1rem 5%; display: flex; justify-content: space-between; }
        .container { padding: 2rem 5%; max-width: 700px; margin: 0 auto; }
        .card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 1.2rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
        select, textarea, input { width: 100%; padding: 0.8rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;}
        .btn { background: var(--primary); color: white; border: none; padding: 1rem; cursor: pointer; border-radius: 4px; font-weight: bold; width: 100%; }
        .btn-disqualify {
            background-color: #d32f2f;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-disqualify:hover {
            background-color: #b71c1c;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
            font-weight: bold;
        }

        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }

        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
    </style>
</head>
<body>

<header>
    <span>CES Admin / Candidates</span>
    <a href="admin_dashboard.php" style="color:white; text-decoration:none;">&larr; Dashboard</a>
</header>

<div class="container">
    <div class="card">
        <h2>Add New Candidate</h2>
        <?php if(isset($success)) echo "<p style='color:green;'>$success</p>"; ?>

    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <h2>Register New Candidate</h2>
        <?php
            if($elections) { $elections->data_seek(0); } 
            if($students) { $students->data_seek(0); }
        ?>
        
        <a href="admin_dashboard.php" style="text-decoration: none; background: #555; color: white; padding: 10px 15px; border-radius: 5px; font-size: 0.9rem;">
        ← Back to Dashboard
        </a>
    </div>
    
        <form action="manage_candidates.php" method="POST" enctype="multipart/form-data">
            <label>Select Election:</label>
            <select name="electionID" id="electionID" required style="width: 100%; padding: 8px;">
                <option value="">-- Select Election --</option>
                <?php while($e = $elections->fetch_assoc()): ?>
                    <option value="<?php echo $e['electionID']; ?>">
                        <?php echo htmlspecialchars($e['title']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Select Student:</label>
            <select name="studentID" id="userID" required style="width: 100%; padding: 8px;">
                <option value="">-- Select Student --</option>
                <?php while($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['userID'] ?>"><?= $s['fullName'] ?></option>
                <?php endwhile; ?>
            </select>

            <label>Manifesto:</label>
            <textarea name="manifesto" required></textarea>

            <div style="margin: 15px 0;">
                <label style="display: block; font-weight: bold; margin-bottom: 5px;">
                     Candidate Photo (Recommended 400x400px):
                </label>
                <input type="file" name="photo" accept="image/*" required 
                       style="padding: 10px; border: 1px dashed #2e7d32; width: 100%; box-sizing: border-box;">
            </div>

            <button type="submit" name="add_candidate">
                Register Candidate
            </button>
        </form>

    </div>
<?php if (isset($_GET['success']) && $_GET['success'] == 'disqualified'): ?>
    <div class="alert alert-success">
        <strong>Success!</strong> The candidate has been disqualified and the action has been recorded in the audit log.
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger">
        <strong>Error!</strong> An issue occurred while trying to process the disqualification. Please check the system logs.
    </div>
<?php endif; ?>    
</div>

<div class="container" style="margin-top: 50px;">
    <h2>Registered Candidates</h2>
    <?php
    $list = $conn->query("SELECT c.candidateID, c.fullName, c.photo, e.title 
                         FROM candidates c 
                         LEFT JOIN elections e ON c.electionID = e.electionID");
            
    if(!$list) { 
        die("Table Query Failed: " . $conn->error);
    }
     echo "Total Candidates: " . $list->num_rows;  
    ?>
    
    <table style="width:100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
        <thead>
            <tr style="background: #2e7d32; color: white; text-align: left;">
                <th style="padding: 12px;">Photo</th>
                <th style="padding: 12px;">Full Name</th>
                <th style="padding: 12px;">Election</th>
                <th style="padding: 12px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $list->fetch_assoc()): ?>
            <tr style="border-bottom: 1px solid #ddd;">
                <td style="padding: 12px;">
                    <a href="Uploads/<?php echo $row['photo']; ?>" target="_blank">
                        <img src="Uploads/<?php echo $row['photo']; ?>" 
                             style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; cursor: zoom-in;" 
                             title="Click to see full size">
                    </a>
                </td>
                <td style="padding: 12px; font-weight: bold;">
                    <?php echo htmlspecialchars($row['fullName']); ?>
                </td>
                <td style="padding: 12px;">
                    <?php echo htmlspecialchars($row['title']); ?>
                </td>
                <td style="padding: 12px;">
                    <a href="delete_candidate.php?id=<?php echo $row['candidateID']; ?>" 
                       onclick="return confirm('Are you sure you want to delete this candidate?');" 
                       style="color: #d32f2f; text-decoration: none; font-weight: bold; border: 1px solid #d32f2f; padding: 5px 10px; border-radius: 4px;">
                       Delete
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php if (isset($_GET['success'])): ?>
<script>
    // This finds the first form on your page and wipes all fields
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.querySelector("form");
        if (form) {
            form.reset();
            // Also clear the image preview if you added one
            const preview = document.getElementById('preview');
            if (preview) preview.style.display = 'none';
        }
    });
</script>
<?php endif; ?>

<script>
function confirmDisqualification(form) {
    let reason = form.reason.value;
    return confirm("Are you sure you want to disqualify this candidate for the following reason: \n\n" + reason + "?");
}
</script>

</body>
</html>