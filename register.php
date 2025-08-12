<?php
require_once 'db.php';
require_once 'send_email.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $activation_code = bin2hex(random_bytes(16));
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (email, password, activation_code) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $password, $activation_code);
        
        if ($stmt->execute()) {
            // Send activation email
            $activation_link = "http://yourdomain.com/activate.php?code=$activation_code";
            $subject = "Activate your AI HackShield account";
            $message = "Please click the following link to activate your account: $activation_link";
            
            if (send_email($email, $subject, $message)) {
                header("Location: register_success.php?email=$email");
                exit();
            } else {
                $error = "Failed to send activation email. Please try again.";
            }
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Register | AI HackShield</title>
    <!-- Same head content as index.html -->
</head>
<body>
    <!-- Same UI as the register section in index.html -->
</body>
</html>