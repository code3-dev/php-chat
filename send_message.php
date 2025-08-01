<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/Chat.php';
require 'app/models/User.php';
require 'app/services/PusherService.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'غیر مجاز']);
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$chatModel = new Chat($database, $config);
$userModel = new User($database);
$pusherService = new PusherService($config);

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'متد غیر مجاز']);
    exit;
}

// Get and validate input
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$replyTo = isset($_POST['reply_to']) && is_numeric($_POST['reply_to']) ? (int)$_POST['reply_to'] : null;
$userId = $_SESSION['user_id'];

// Validate message
if (empty($message)) {
    echo json_encode(['status' => 'error', 'message' => 'پیام نمی‌تواند خالی باشد']);
    exit;
}

if (strlen($message) > $config['chat']['max_message_length']) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'پیام بیش از حد مجاز طولانی است (حداکثر ' . $config['chat']['max_message_length'] . ' کاراکتر)'
    ]);
    exit;
}

// Check rate limiting (simple implementation)
$recentMessages = $database->count('messages', [
    'user_id' => $userId,
    'created_at[>]' => date('Y-m-d H:i:s', time() - 60) // Last minute
]);

if ($recentMessages >= $config['rate_limit']['messages_per_minute']) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'شما بیش از حد مجاز پیام ارسال کرده‌اید. لطفاً کمی صبر کنید'
    ]);
    exit;
}

// Validate reply_to if provided
if ($replyTo) {
    $replyMessage = $chatModel->getMessageById($replyTo);
    if (!$replyMessage) {
        echo json_encode(['status' => 'error', 'message' => 'پیام مورد نظر برای پاسخ یافت نشد']);
        exit;
    }
}

// Security: Clean message content
$message = htmlspecialchars_decode($message); // Allow basic formatting
$message = trim($message);

// Send message
try {
    $messageId = $chatModel->sendMessage($userId, $message, $replyTo);
    
    if ($messageId) {
        // Update user's last activity
        $userModel->updateUserOnlineStatus($userId, true);
        
        // Get the sent message with user details for broadcasting
        $sentMessage = $database->get(
            'messages',
            [
                "[>]users" => ["user_id" => "id"],
                "[>]messages(reply_msg)" => ["reply_to" => "id"],
                "[>]users(reply_user)" => ["reply_msg.user_id" => "id"]
            ],
            [
                'messages.id',
                'messages.user_id',
                'messages.message',
                'messages.reply_to',
                'messages.message_type',
                'messages.file_path',
                'messages.is_edited',
                'messages.created_at',
                'users.username',
                'users.full_name',
                'users.avatar',
                'reply_msg.message(reply_message)',
                'reply_user.username(reply_username)',
                'reply_user.full_name(reply_full_name)'
            ],
            ['messages.id' => $messageId]
        );
        
        // Format message data for broadcasting
        $messageData = [
            'id' => $sentMessage['id'],
            'user_id' => $sentMessage['user_id'],
            'username' => $sentMessage['username'],
            'full_name' => $sentMessage['full_name'],
            'avatar' => $sentMessage['avatar'],
            'message' => $sentMessage['message'],
            'reply_to' => $sentMessage['reply_to'],
            'reply_message' => $sentMessage['reply_message'],
            'reply_username' => $sentMessage['reply_username'],
            'reply_full_name' => $sentMessage['reply_full_name'],
            'message_type' => $sentMessage['message_type'],
            'file_path' => $sentMessage['file_path'],
            'is_edited' => $sentMessage['is_edited'],
            'created_at' => $sentMessage['created_at'],
            'timestamp' => time()
        ];
        
        // Broadcast the new message via Pusher
        $pusherService->broadcastNewMessage($messageData);
        
        // Also broadcast updated online users list
        $onlineUsers = $userModel->getOnlineUsers();
        $pusherService->broadcastOnlineUsers($onlineUsers);
        
        echo json_encode([
            'status' => 'success',
            'message_id' => $messageId,
            'message' => 'پیام با موفقیت ارسال شد'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'خطا در ارسال پیام']);
    }
} catch (Exception $e) {
    // Log error in production
    error_log('Chat send message error: ' . $e->getMessage());
    
    echo json_encode([
        'status' => 'error', 
        'message' => $config['app']['debug'] ? $e->getMessage() : 'خطای سرور'
    ]);
}
