<?php
require 'db_connect.php';
date_default_timezone_set('Africa/Nairobi');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullName = $conn->real_escape_string($_POST['fullName']);
    $email = $conn->real_escape_string($_POST['email']);
    $registrationNo = $conn->real_escape_string($_POST['regNo']);
    
    // 1. Capture the plain text password from the form
    $plainPassword = $_POST['password'];

    // 2. Hash it using the PASSWORD_DEFAULT algorithm 
    $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

    $security_answer = $conn->real_escape_string($_POST['security_answer']);

    // 3. Use the HASHED variable in your SQL statement
    $sql = "INSERT INTO Users (fullName, email, registrationNo, passwordHash, security_answer) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    // Bind the $hashedPassword, NOT the $plainPassword
    $stmt->bind_param("sssss", $fullName, $email, $registrationNo, $passwordHash, $security_answer);

    if ($stmt->execute()) {
        header("Location: index.php?success=registered");
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>