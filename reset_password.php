<?php
require 'db_connect.php';
session_start();

if (!isset($_SESSION['allow_reset'])) {
    header("Location: forgot_password.php");
    exit();
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pass = $_POST['password'];
    $conf = $_POST['confirm_password'];

    if ($pass !== $conf) {
        $error = "Passwords do not match!";
    } else {
        $new_pass = password_hash($pass, PASSWORD_DEFAULT);
        $uID = $_SESSION['allow_reset'];

        $update = $conn->prepare("UPDATE users SET passwordHash = ? WHERE userID = ?");
        $update->bind_param("si", $new_pass, $uID);

        if ($update->execute()) {
            unset($_SESSION['allow_reset']);
            header("Location: index.php?success=password_changed");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Set New Password | CES</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; background: #f4f4f4; }
        .box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); border-top: 6px solid #2e7d32; width: 100%; max-width: 400px; text-align: center; }
        h2 { color: #333; margin-top: 0; }
        .input-group { position: relative; margin: 15px 0; }
        input { width: 100%; padding: 12px; padding-right: 40px; border: 1px solid #ddd; border-radius: 5px; font-size: 1rem; box-sizing: border-box; }
        .toggle-eye { position: absolute; right: 12px; top: 14px; cursor: pointer; color: #777; }
        button { background: #2e7d32; color: white; border: none; padding: 14px; width: 100%; border-radius: 5px; cursor: pointer; font-size: 1rem; font-weight: bold; transition: 0.3s; margin-top: 10px; }
        button:hover { background: #1b5e20; }
        .error { color: #d32f2f; font-size: 0.9rem; margin-bottom: 10px; display: block; }
    </style>
</head>
<body>

<div class="box">
    <h2>Set New Password</h2>
    <p style="color:#666; font-size: 0.9rem;">Choose a strong password to secure your account.</p>
    
    <?php if($error) echo "<span class='error'>$error</span>"; ?>

    <form method="POST">
        <div class="input-group">
            <input type="password" name="password" id="pass" placeholder="New Password" required minlength="6">
            <i class="fa-solid fa-eye toggle-eye" onclick="togglePass('pass', this)"></i>
        </div>

        <div class="input-group">
            <input type="password" name="confirm_password" id="conf" placeholder="Confirm New Password" required>
            <i class="fa-solid fa-eye toggle-eye" onclick="togglePass('conf', this)"></i>
        </div>

        <button type="submit">Update Password</button>
    </form>
</div>

<script>
function togglePass(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}
</script>

</body>
</html>