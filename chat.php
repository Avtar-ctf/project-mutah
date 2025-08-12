<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($email);
$stmt->fetch();
$stmt->close();

// Handle chat message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    $timestamp = date('Y-m-d H:i:s');

    // تخزين الرسالة أولاً
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, message, is_ai, created_at) VALUES (?, ?, 0, ?)");
    $stmt->bind_param("iss", $user_id, $message, $timestamp);
    $stmt->execute();
    $stmt->close();

    // 🔗 تنفيذ سكريبت التحليل إن كان المدخل رابطاً
    $aiResponse = "❌ لم يتم التعرف على نوع الهجوم. يرجى إدخال رابط يحتوي على حمولة XSS أو SQLi.";
    if (filter_var($message, FILTER_VALIDATE_URL)) {
        $escaped = escapeshellarg($message);
        $cmd = "python3 analyze_log.py $escaped";
        $output = shell_exec($cmd);
        $result = json_decode($output, true);

        if ($result && isset($result['predicted_label'])) {
            $aiResponse = "🔍 تم تحليل الرابط:\n"
                        . "🧪 Decoded: `" . $result['decoded_url'] . "`\n"
                        . "🧠 التصنيف: " . $result['predicted_label'] . "\n"
                        . "📊 الثقة: " . json_encode($result['confidence'], JSON_UNESCAPED_UNICODE);
        }
    }

    // تخزين رد AI
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, message, is_ai, created_at) VALUES (?, ?, 1, ?)");
    $stmt->bind_param("iss", $user_id, $aiResponse, $timestamp);
    $stmt->execute();
    $stmt->close();
}
// Get chat history
$stmt = $conn->prepare("SELECT message, is_ai, created_at FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Chat | AI HackShield</title>
    <!-- Same head content as index.html -->
</head>
<body class="min-h-screen bg-gray-900">
    <!-- Same header and chat interface as in index.html -->
    
    <script>
        // Load chat history
        const messages = <?= json_encode($messages) ?>;
        const messagesContainer = document.getElementById('chat-messages');
        
        messages.forEach(msg => {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'flex flex-col';
            
            if (msg.is_ai) {
                messageDiv.innerHTML = `
                    <div class="chat-bubble ai-bubble">
                        <div class="flex items-center mb-1">
                            <div class="h-6 w-6 rounded-full bg-green-500 flex items-center justify-center mr-2">
                                <i class="fas fa-robot text-xs text-white"></i>
                            </div>
                            <span class="font-bold text-green-400">AI HackShield</span>
                        </div>
                        <p>${msg.message}</p>
                    </div>
                `;
            } else {
                messageDiv.innerHTML = `
                    <div class="chat-bubble user-bubble">
                        <div class="flex items-center mb-1">
                            <div class="h-6 w-6 rounded-full bg-blue-500 flex items-center justify-center mr-2">
                                <i class="fas fa-user text-xs text-white"></i>
                            </div>
                            <span class="font-bold text-blue-300">You</span>
                        </div>
                        <p>${msg.message}</p>
                    </div>
                `;
            }
            
            messagesContainer.appendChild(messageDiv);
        });
        
        // Scroll to bottom of chat
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
        
        // Handle form submission
        document.getElementById('chat-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('chat-input');
            const message = input.value.trim();
            
            if (message) {
                // Submit via AJAX
                fetch('chat.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `message=${encodeURIComponent(message)}`
                })
                .then(response => {
                    if (response.ok) {
                        location.reload(); // Refresh to show new messages
                    }
                });
            }
        });
    </script>
</body>
</html>