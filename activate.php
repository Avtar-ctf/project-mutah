<?php
require_once 'db.php';

if (isset($_GET['code'])) {
    $code = $conn->real_escape_string($_GET['code']);
    
    $stmt = $conn->prepare("SELECT id FROM users WHERE activation_code = ? AND activated = 0");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 1) {
        $stmt = $conn->prepare("UPDATE users SET activated = 1, activation_code = NULL WHERE activation_code = ?");
        $stmt->bind_param("s", $code);
        
        if ($stmt->execute()) {
            $success = "Your account has been activated successfully! You can now login.";
        } else {
            $error = "Activation failed. Please try again.";
        }
    } else {
        $error = "Invalid or expired activation link.";
    }
    $stmt->close();
} else {
    $error = "No activation code provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Account Activation | AI HackShield</title>
    <!-- Same head content as index.html -->
</head>
<body class="min-h-screen bg-gray-900 flex items-center justify-center">
    <div class="max-w-md w-full bg-gray-800 p-8 rounded-xl shadow-lg text-center">
        <div class="flex justify-center mb-4">
            <div class="bg-blue-500 p-3 rounded-lg">
                <i class="fas fa-shield-alt text-white text-3xl"></i>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <h2 class="text-2xl font-bold text-white mb-2">Account Activated</h2>
            <p class="text-gray-300 mb-6"><?= $success ?></p>
            <a href="index.php" 
                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md transition-colors duration-200">
                <i class="fas fa-sign-in-alt mr-2"></i> Go to Login
            </a>
        <?php else: ?>
            <h2 class="text-2xl font-bold text-white mb-2">Activation Error</h2>
            <p class="text-red-400 mb-6"><?= $error ?></p>
            <a href="index.php" 
                class="inline-flex items-center px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-md transition-colors duration-200">
                <i class="fas fa-arrow-left mr-2"></i> Return to Login
            </a>
        <?php endif; ?>
    </div>
</body>
</html>