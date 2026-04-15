<?php
date_default_timezone_set('Africa/Nairobi'); // Set timezone to Lagos
require 'db_connect.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reg = $_POST['regNo'];
    $ans = $_POST['answer'];

    // Check if both match
    $stmt = $conn->prepare("SELECT userID FROM users WHERE registrationNo = ? AND security_answer = ?");
    $stmt->bind_param("ss", $reg, $ans);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['allow_reset'] = $user['userID']; // Authorization for next page
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Incorrect details. Please try again.";
    }
}
?>
<style>
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        display: flex; 
        justify-content: center; 
        align-items: center; /* Centers it vertically too */
        min-height: 100vh; /* Takes up full screen height */
        margin: 0;
        background: #f4f4f4; 
    }
    
    .box { 
        background: white; 
        padding: 40px; /* More internal space */
        border-radius: 12px; 
        box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
        border-top: 6px solid #2e7d32; 
        width: 100%;
        max-width: 450px; /* Increases the overall size of the card */
        text-align: center;
    }

    h2 { color: #333; margin-bottom: 10px; }
    
    p { color: #666; margin-bottom: 25px; font-size: 0.95rem; }

    input { 
        display: block; 
        width: 100%; 
        box-sizing: border-box; /* Ensures padding doesn't break width */
        margin: 15px 0; 
        padding: 12px; 
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 1rem;
    }

    button { 
        background: #2e7d32; 
        color: white; 
        border: none; 
        padding: 14px; 
        width: 100%; 
        border-radius: 5px;
        cursor: pointer; 
        font-size: 1rem;
        font-weight: bold;
        transition: background 0.3s;
    }

    button:hover { background: #1b5e20; }

    .back-link { 
        display: inline-block; 
        margin-top: 20px; 
        color: #2e7d32; 
        text-decoration: none; 
        font-weight: 600; 
    }
</style>

<div class="box">
    <h2>Account Recovery</h2>
    <p>Verify your identity to reset password.</p>
    <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST">
        <input type="text" name="regNo" placeholder="Registration Number" required>
        <input type="text" name="answer" placeholder="Security Answer (Your secret word)" required>
        <button type="submit">Verify Identity</button>
    </form>
    <br><a href="index.php">Back to Login</a>
</div>