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
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$since = isset($_GET['since']) ? (int)$_GET['since'] : null;
$limit = $config['chat']['messages_per_page'];

// Fetch messages
if ($since) {
    // Get only new messages since last fetch
    $messages = $chatModel->getLatestMessages($limit, date('Y-m-d H:i:s', $since));
} else {
    // Get paginated messages
    $messages = $chatModel->getMessages($page, $limit);
}

// Reverse to show oldest first (for proper display order)
$messages = array_reverse($messages);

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

// Display messages
if (empty($messages)) {
    echo '<div class="loading">هیچ پیامی یافت نشد</div>';
} else {
    foreach ($messages as $message) {
        $isOwn = (isset($message['user_id']) && $message['user_id'] == $_SESSION['user_id']);
        $messageClass = $isOwn ? 'message own' : 'message';
        $avatar = getUserAvatar($message['full_name']);
        
        echo '<div class="' . $messageClass . '" data-id="' . $message['id'] . '">';
        
        // Avatar
        if (!$isOwn) {
            echo '<div class="message-avatar">' . $avatar . '</div>';
        }
        
        echo '<div class="message-content">';
        
        // Message header (author and time)
        if (!$isOwn) {
            echo '<div class="message-header">';
            echo '<span class="message-author">' . htmlspecialchars($message['full_name']) . '</span>';
            echo '<span class="message-time">' . timeAgo($message['created_at']) . '</span>';
            echo '</div>';
        }
        
        echo '<div class="message-bubble">';
        
        // Reply info if this is a reply
        if ($message['reply_to'] && $message['reply_message']) {
            echo '<div class="reply-info">';
            echo '<div class="reply-author">' . htmlspecialchars($message['reply_full_name']) . '</div>';
            echo '<div class="reply-text">' . htmlspecialchars(mb_substr($message['reply_message'], 0, 100)) . (mb_strlen($message['reply_message']) > 100 ? '...' : '') . '</div>';
            echo '</div>';
        }
        
        // Message content
        echo '<div class="message-text">' . nl2br(htmlspecialchars($message['message']));
        
        // Edited indicator
        if ($message['is_edited']) {
            echo ' <span style="font-size: 11px; opacity: 0.7;">(ویرایش شده)</span>';
        }
        
        echo '</div>';
        
        // Message time for own messages
        if ($isOwn) {
            echo '<div style="font-size: 11px; opacity: 0.7; margin-top: 5px; text-align: left;">' . timeAgo($message['created_at']) . '</div>';
        }
        
        echo '</div>'; // message-bubble
        
        // Message actions
        echo '<div class="message-actions">';
        
        if (!$isOwn) {
            echo '<button class="action-btn" onclick="replyToMessage(' . $message['id'] . ', \'' . htmlspecialchars($message['full_name'], ENT_QUOTES) . '\', \'' . htmlspecialchars(str_replace(["\r", "\n"], " ", $message['message']), ENT_QUOTES) . '\')">';
            echo '<i class="fas fa-reply"></i> پاسخ';
            echo '</button>';
        }
        
        // Edit and delete for own messages
        if ($isOwn) {
            echo '<button class="action-btn" onclick="editMessage(' . $message['id'] . ')">';
            echo '<i class="fas fa-edit"></i> ویرایش';
            echo '</button>';
            echo '<button class="action-btn" onclick="deleteMessage(' . $message['id'] . ')">';
            echo '<i class="fas fa-trash"></i> حذف';
            echo '</button>';
        }
        
        echo '</div>'; // message-actions
        echo '</div>'; // message-content
        
        // Avatar for own messages
        if ($isOwn) {
            echo '<div class="message-avatar">' . $avatar . '</div>';
        }
        
        echo '</div>'; // message
    }
}

