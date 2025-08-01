<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/Chat.php';
require 'app/models/User.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$chatModel = new Chat($database, $config);

// Get parameters
$lastMessageId = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

// Fetch only new messages since last_id
$messages = $database->select(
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
    [
        'messages.id[>]' => $lastMessageId,
        "ORDER" => ["messages.created_at" => "ASC"]
    ]
);

// Helper function to format time
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'الان';
    if ($time < 3600) return floor($time/60) . ' دقیقه پیش';
    if ($time < 86400) return floor($time/3600) . ' ساعت پیش';
    if ($time < 2592000) return floor($time/86400) . ' روز پیش';
    
    return date('Y/m/d H:i', strtotime($datetime));
}

// Helper function to get user avatar
function getUserAvatar($fullName) {
    return strtoupper(mb_substr($fullName, 0, 1, 'UTF-8'));
}

$messagesHtml = '';
$newMessageIds = [];

// Ensure $messages is an array, not null
if (!$messages || !is_array($messages)) {
    $messages = [];
}

foreach ($messages as $message) {
    $newMessageIds[] = $message['id'];
    $isOwn = (isset($message['user_id']) && $message['user_id'] == $_SESSION['user_id']);
    $messageClass = $isOwn ? 'message own' : 'message';
    $avatar = getUserAvatar($message['full_name']);
    
    $messagesHtml .= '<div class="' . $messageClass . '" data-id="' . $message['id'] . '">';
    
    // Avatar
    if (!$isOwn) {
        $messagesHtml .= '<div class="message-avatar">' . $avatar . '</div>';
    }
    
    $messagesHtml .= '<div class="message-content">';
    
    // Message header (author and time)
    if (!$isOwn) {
        $messagesHtml .= '<div class="message-header">';
        $messagesHtml .= '<span class="message-author">' . htmlspecialchars($message['full_name']) . '</span>';
        $messagesHtml .= '<span class="message-time">' . timeAgo($message['created_at']) . '</span>';
        $messagesHtml .= '</div>';
    }
    
    $messagesHtml .= '<div class="message-bubble">';
    
    // Reply info if this is a reply
    if ($message['reply_to'] && $message['reply_message']) {
        $messagesHtml .= '<div class="reply-info">';
        $messagesHtml .= '<div class="reply-author">' . htmlspecialchars($message['reply_full_name']) . '</div>';
        $messagesHtml .= '<div class="reply-text">' . htmlspecialchars(mb_substr($message['reply_message'], 0, 100)) . (mb_strlen($message['reply_message']) > 100 ? '...' : '') . '</div>';
        $messagesHtml .= '</div>';
    }
    
    // Message content
    $messagesHtml .= '<div class="message-text">' . nl2br(htmlspecialchars($message['message']));
    
    // Edited indicator
    if ($message['is_edited']) {
        $messagesHtml .= ' <span style="font-size: 11px; opacity: 0.7;">(ویرایش شده)</span>';
    }
    
    $messagesHtml .= '</div>';
    
    // Message time for own messages
    if ($isOwn) {
        $messagesHtml .= '<div style="font-size: 11px; opacity: 0.7; margin-top: 5px; text-align: left;">' . timeAgo($message['created_at']) . '</div>';
    }
    
    $messagesHtml .= '</div>'; // message-bubble
    
    // Message actions
    $messagesHtml .= '<div class="message-actions">';
    
    if (!$isOwn) {
        $messagesHtml .= '<button class="action-btn" onclick="replyToMessage(' . $message['id'] . ', \'' . htmlspecialchars($message['full_name'], ENT_QUOTES) . '\', \'' . htmlspecialchars(str_replace(["\r", "\n"], " ", $message['message']), ENT_QUOTES) . '\')">';
        $messagesHtml .= '<i class="fas fa-reply"></i> پاسخ';
        $messagesHtml .= '</button>';
    }
    
    // Edit and delete for own messages
    if ($isOwn) {
        $messagesHtml .= '<button class="action-btn" onclick="editMessage(' . $message['id'] . ')">';
        $messagesHtml .= '<i class="fas fa-edit"></i> ویرایش';
        $messagesHtml .= '</button>';
        $messagesHtml .= '<button class="action-btn" onclick="deleteMessage(' . $message['id'] . ')">';
        $messagesHtml .= '<i class="fas fa-trash"></i> حذف';
        $messagesHtml .= '</button>';
    }
    
    $messagesHtml .= '</div>'; // message-actions
    $messagesHtml .= '</div>'; // message-content
    
    // Avatar for own messages
    if ($isOwn) {
        $messagesHtml .= '<div class="message-avatar">' . $avatar . '</div>';
    }
    
    $messagesHtml .= '</div>'; // message
}

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'messages_html' => $messagesHtml,
    'new_message_ids' => $newMessageIds,
    'count' => count($messages)
]);
