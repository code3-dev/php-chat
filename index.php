<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/User.php';
require 'app/models/Chat.php';
require 'app/services/PusherService.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$userModel = new User($database);
$chatModel = new Chat($database, $config);
$pusherService = new PusherService($config);

// Get current user info
$currentUser = $userModel->getUserById($_SESSION['user_id']);
if (!$currentUser) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Update user online status
$userModel->updateUserOnlineStatus($_SESSION['user_id'], true);

// Broadcast user joined event
$pusherService->broadcastUserJoined($currentUser);

// Get online users
$onlineUsers = $userModel->getOnlineUsers();
$chatStats = $chatModel->getChatStats();

// Broadcast updated online users list
$pusherService->broadcastOnlineUsers($onlineUsers);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $config['app']['name'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta name="theme-color" content="<?= $config['ui']['primary_color'] ?>">
    <style>
        :root {
            --primary-color: <?= $config['ui']['primary_color'] ?>;
            --secondary-color: <?= $config['ui']['secondary_color'] ?>;
            --success-color: <?= $config['ui']['success_color'] ?>;
            --warning-color: <?= $config['ui']['warning_color'] ?>;
            --danger-color: <?= $config['ui']['danger_color'] ?>;
            --font-family: '<?= $config['ui']['font_family'] ?>', sans-serif;
            --dark-bg: #1a1a2e;
            --dark-secondary: #16213e;
            --dark-card: #0f3460;
            --text-light: #e8e8e8;
            --text-muted: #b0b0b0;
            --border-color: rgba(255, 255, 255, 0.1);
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 12px 48px rgba(0, 0, 0, 0.15);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: var(--font-family);
            background: var(--dark-bg);
            color: var(--text-light);
            min-height: 100vh;
            direction: rtl;
            overflow: hidden;
        }
        
        .chat-container {
            display: flex;
            height: 100vh;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Sidebar */
        .sidebar {
            width: 300px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-left: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            background: var(--primary-color);
            color: white;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .user-details h3 {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .user-details span {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .chat-stats {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            opacity: 0.9;
        }
        
        .online-users {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
        }
        
        .online-users h4 {
            margin-bottom: 15px;
            font-size: 14px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .user-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: background 0.2s;
        }
        
        .user-item:hover {
            background: rgba(0, 0, 0, 0.05);
        }
        
        .user-item .avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
        
        .user-item .name {
            font-size: 13px;
            font-weight: 500;
            color: black;
        }
        
        .online-indicator {
            width: 8px;
            height: 8px;
            background: var(--success-color);
            border-radius: 50%;
            margin-right: auto;
        }
        
        /* Main Chat Area */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .chat-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }
        
        .chat-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 50%;
            background: var(--secondary-color);
            color: #666;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        
        .btn-icon:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.05);
        }
        
        /* Messages Area */
        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            scroll-behavior: smooth;
        }
        
        .message {
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            opacity: 0;
            animation: messageSlideIn 0.3s ease forwards;
        }
        
        .message.own {
            flex-direction: row-reverse;
        }
        
        .message.own .message-bubble {
            background: var(--primary-color);
            color: white;
        }
        
        .message.own .message-bubble::before {
            left: -8px;
            border-left: none;
            border-right: 10px solid var(--primary-color);
        }
        
        .message-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--secondary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            color: var(--primary-color);
            flex-shrink: 0;
        }
        
        .message-content {
            max-width: 70%;
        }
        
        .message-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        
        .message-author {
            font-size: 13px;
            font-weight: 600;
            color: #666;
        }
        
        .message-time {
            font-size: 11px;
            color: #999;
        }
        
        .message-bubble {
            background: white;
            padding: 12px 15px;
            border-radius: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: relative;
            word-wrap: break-word;
        }
        
        .message-bubble::before {
            content: '';
            position: absolute;
            top: 15px;
            right: -8px;
            width: 0;
            height: 0;
            border-top: 8px solid transparent;
            border-bottom: 8px solid transparent;
            border-right: 10px solid white;
        }
        
        .reply-info {
            background: rgba(0, 0, 0, 0.05);
            padding: 8px 12px;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: 12px;
            border-right: 3px solid var(--primary-color);
        }
        
        .reply-author {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .reply-text {
            color: #666;
            margin-top: 2px;
        }
        
        .message-actions {
            display: flex;
            gap: 5px;
            margin-top: 5px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        
        .message:hover .message-actions {
            opacity: 1;
        }
        
        .action-btn {
            background: none;
            border: none;
            color: #999;
            font-size: 12px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 12px;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background: rgba(0, 0, 0, 0.05);
            color: var(--primary-color);
        }
        
        /* Message Input */
        .message-input {
            padding: 20px;
            background: white;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .reply-preview {
            background: var(--secondary-color);
            padding: 10px 15px;
            border-radius: 8px;
            margin-bottom: 10;
            border-right: 3px solid var(--primary-color);
            display: none;
        }
        
        .reply-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 5px;
        }
        
        .reply-preview-title {
            font-size: 12px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .reply-cancel {
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 14px;
        }
        
        .reply-preview-content {
            font-size: 13px;
            color: #666;
        }
        
        .input-container {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--secondary-color);
            border-radius: 25px;
            padding: 5px;
        }
        
        .message-input-field {
            flex: 1;
            border: none;
            background: none;
            padding: 12px 15px;
            font-size: 14px;
            font-family: var(--font-family);
            outline: none;
            resize: none;
            max-height: 100px;
        }
        
        .input-actions {
            display: flex;
            gap: 5px;
            padding-left: 10px;
        }
        
        .send-btn {
            width: 40px;
            height: 40px;
            border: none;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        
        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .send-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Loading */
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        
        .typing-indicator {
            display: none;
            padding: 10px 20px;
            color: #666;
            font-size: 13px;
            font-style: italic;
        }
        
        /* Animations */
        @keyframes messageSlideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .pulse {
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        /* Mobile Users Modal */
        .mobile-users-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            width: 50px;
            height: 50px;
            border: none;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            box-shadow: var(--shadow-hover);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .mobile-users-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        .mobile-users-btn .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .users-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(10px);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        
        .users-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: var(--dark-secondary);
            border-radius: 20px;
            padding: 0;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            overflow: hidden;
            box-shadow: var(--shadow-hover);
            border: 1px solid var(--border-color);
            animation: slideUp 0.3s ease;
        }
        
        .modal-header {
            background: var(--primary-color);
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .modal-title {
            font-size: 18px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }
        
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .modal-body {
            padding: 20px;
            max-height: 60vh;
            overflow-y: auto;
        }
        
        .modal-body .user-item {
            background: var(--dark-card);
            border-radius: 12px;
            margin-bottom: 10px;
            padding: 12px;
            border: 1px solid var(--border-color);
            transition: all 0.2s;
        }
        
        .modal-body .user-item:hover {
            background: rgba(102, 126, 234, 0.1);
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .modal-body .user-item .avatar {
            background: var(--primary-color);
            width: 35px;
            height: 35px;
            font-size: 14px;
        }
        
        .modal-body .user-item .name {
            color: white;
            font-size: 14px;
            font-weight: 500;
        }
        
        .modal-body .online-indicator {
            width: 10px;
            height: 10px;
            background: var(--success-color);
            box-shadow: 0 0 10px var(--success-color);
        }
        
        /* Enhanced Message Bubbles */
        .message-bubble {
            background: white;
            padding: 15px 18px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            position: relative;
            word-wrap: break-word;
            border: 1px solid rgba(0, 0, 0, 0.05);
            color: black;
        }
        
        .message.own .message-bubble {
            background: linear-gradient(135deg, var(--primary-color) 0%, #5a67d8 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        /* Enhanced Input Area */
        .input-container {
            background: var(--dark-card);
            border-radius: 25px;
            padding: 8px;
            border: 2px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .input-container:focus-within {
            border-color: var(--primary-color);
            box-shadow: 0 0 20px rgba(102, 126, 234, 0.2);
        }
        
        .message-input-field {
            background: transparent;
            color: var(--text-light);
            padding: 15px 18px;
        }
        
        .message-input-field::placeholder {
            color: var(--text-muted);
        }
        
        /* Emoji Picker Styles */
        .emoji-picker-container {
            position: absolute;
            bottom: 100%;
            right: 10px;
            z-index: 1000;
            margin-bottom: 10px;
            display: none;
        }
        
        .emoji-picker-container.show {
            display: block;
        }
        
        emoji-picker {
            --background: var(--dark-secondary);
            --border-color: var(--border-color);
            --button-active-background: var(--primary-color);
            --button-hover-background: rgba(102, 126, 234, 0.1);
            --emoji-size: 1.375rem;
            --emoji-padding: 0.5rem;
            --category-emoji-size: 1.125rem;
            --category-emoji-padding: 0.25rem;
            --indicator-color: var(--primary-color);
            --input-border-color: var(--border-color);
            --input-font-color: var(--text-light);
            --input-font-size: 1rem;
            --input-line-height: 1.5;
            --input-padding: 0.5rem;
            --input-placeholder-color: var(--text-muted);
            --num-columns: 8;
            --outline-color: var(--primary-color);
            --outline-size: 2px;
            --skintone-border-radius: 1rem;
            --text-color: var(--text-light);
            
            border-radius: 12px;
            box-shadow: var(--shadow-hover);
            border: 1px solid var(--border-color);
            max-height: 350px;
            width: 320px;
        }
        
        /* Hide search input */
        emoji-picker .search-wrapper {
            display: none !important;
        }
        
        /* Hide flags category */
        emoji-picker .category[data-category="flags"] {
            display: none !important;
        }
        
        /* Hide flags tab button */
        emoji-picker .nav-button[aria-label*="flag"],
        emoji-picker .nav-button[data-category="flags"] {
            display: none !important;
        }
        
        /* Enhanced Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        @keyframes bounce {
            0%, 20%, 53%, 80%, 100% {
                transform: translate3d(0,0,0);
            }
            40%, 43% {
                transform: translate3d(0, -10px, 0);
            }
            70% {
                transform: translate3d(0, -5px, 0);
            }
            90% {
                transform: translate3d(0, -2px, 0);
            }
        }
        
        .bounce {
            animation: bounce 1s;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .chat-container {
                flex-direction: row;
                height: 100vh;
            }
            
            .sidebar {
                display: none;
            }
            
            .mobile-users-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .chat-main {
                width: 100%;
                flex: 1;
            }
            
            .chat-header {
                padding: 15px 20px 15px 80px;
            }
            
            .message-content {
                max-width: 85%;
            }
            
            .messages-container {
                padding: 15px;
            }
            
            .message-input {
                padding: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .mobile-users-btn {
                width: 45px;
                height: 45px;
                top: 15px;
                left: 15px;
            }
            
            .chat-header {
                padding: 12px 15px 12px 70px;
            }
            
            .chat-title {
                font-size: 16px;
            }
            
            .messages-container {
                padding: 10px;
            }
            
            .message-input {
                padding: 10px;
            }
            
            .modal-content {
                width: 95%;
                margin: 10px;
            }
        }
        
        /* Scrollbar */
        .messages-container::-webkit-scrollbar,
        .online-users::-webkit-scrollbar {
            width: 6px;
        }
        
        .messages-container::-webkit-scrollbar-track,
        .online-users::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
            border-radius: 3px;
        }
        
        .messages-container::-webkit-scrollbar-thumb,
        .online-users::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 3px;
        }
        
        .messages-container::-webkit-scrollbar-thumb:hover,
        .online-users::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <!-- Mobile Users Button -->
    <button class="mobile-users-btn" onclick="toggleUsersModal()">
        <i class="fas fa-users"></i>
        <span class="badge" id="online-count-badge"><?= count($onlineUsers) ?></span>
    </button>
    
    <!-- Users Modal -->
    <div class="users-modal" id="users-modal" onclick="closeUsersModal(event)">
        <div class="modal-content" onclick="event.stopPropagation()">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-users"></i>
                    <span>کاربران آنلاین</span>
                    <span class="badge" id="modal-users-count"><?= count($onlineUsers) ?></span>
                </div>
                <button class="modal-close" onclick="closeUsersModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modal-users-list">
                <?php foreach ($onlineUsers as $user): ?>
                    <div class="user-item">
                        <div class="avatar">
                            <?= strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8')) ?>
                        </div>
                        <div class="name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="online-indicator"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="chat-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-details">
                        <h3><?= htmlspecialchars($currentUser['full_name']) ?></h3>
                        <span>@<?= htmlspecialchars($currentUser['username']) ?></span>
                    </div>
                </div>
                <div class="chat-stats">
                    <span><i class="fas fa-users"></i> <?= $chatStats['online_users'] ?> آنلاین</span>
                    <span><i class="fas fa-comments"></i> <?= $chatStats['total_messages'] ?> پیام</span>
                </div>
            </div>
            
            <div class="online-users">
                <h4><i class="fas fa-circle" style="color: var(--success-color); font-size: 8px;"></i> کاربران آنلاین</h4>
                <div id="online-users-list">
                    <?php foreach ($onlineUsers as $user): ?>
                        <div class="user-item">
                            <div class="avatar">
                                <?= strtoupper(mb_substr($user['full_name'], 0, 1, 'UTF-8')) ?>
                            </div>
                            <div class="name"><?= htmlspecialchars($user['full_name']) ?></div>
                            <div class="online-indicator"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Main Chat -->
        <div class="chat-main">
            <div class="chat-header">
                <div class="chat-title">
                    <i class="fas fa-comments"></i> چت روم عمومی
                </div>
                <div class="chat-actions">
                    <button class="btn-icon" onclick="scrollToBottom()" title="رفتن به پایین">
                        <i class="fas fa-arrow-down"></i>
                    </button>
                    <button class="btn-icon" onclick="refreshMessages()" title="بروزرسانی">
                        <i class="fas fa-refresh"></i>
                    </button>
                    <button class="btn-icon" onclick="logout()" title="خروج">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            </div>
            
            <div class="messages-container" id="messages-container">
                <div class="loading">
                    <i class="fas fa-spinner fa-spin"></i> در حال بارگذاری پیام‌ها...
                </div>
            </div>
            
            <div class="typing-indicator" id="typing-indicator">
                <i class="fas fa-ellipsis-h pulse"></i> کاربری در حال تایپ است...
            </div>
            
            <div class="message-input">
                <div class="reply-preview" id="reply-preview">
                    <div class="reply-preview-header">
                        <span class="reply-preview-title">پاسخ به:</span>
                        <button class="reply-cancel" onclick="cancelReply()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="reply-preview-content" id="reply-preview-content"></div>
                </div>
                
                <form id="chat-form">
                    <div class="input-container">
                        <textarea 
                            id="message-input" 
                            name="message" 
                            class="message-input-field" 
                            placeholder="پیام خود را بنویسید..." 
                            rows="1"
                            maxlength="<?= $config['chat']['max_message_length'] ?>"
                            required></textarea>
                        <div class="input-actions">
                            <button type="button" class="btn-icon" id="emoji-btn" onclick="toggleEmojiPicker()" title="ایموجی">
                                <i class="fas fa-smile"></i>
                            </button>
                        </div>
                        <div class="emoji-picker-container" id="emoji-picker-container">
                            <emoji-picker id="emoji-picker"></emoji-picker>
                        </div>
                        <button type="submit" class="send-btn" id="send-btn">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                    <input type="hidden" id="reply-to" name="reply_to" value="">
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script type="module" src="https://cdn.jsdelivr.net/npm/emoji-picker-element@^1/index.js"></script>
    <script>
        // Configuration
        const CONFIG = {
            refreshInterval: <?= $config['chat']['refresh_interval'] ?>,
            messagesPerPage: <?= $config['chat']['messages_per_page'] ?>,
            currentUserId: <?= $_SESSION['user_id'] ?>,
            maxMessageLength: <?= $config['chat']['max_message_length'] ?>,
            pusher: {
                key: '<?= $config['pusher']['key'] ?>',
                cluster: '<?= $config['pusher']['cluster'] ?>',
                channels: {
                    chat: '<?= $config['pusher']['channels']['chat'] ?>',
                    users: '<?= $config['pusher']['channels']['users'] ?>',
                    typing: '<?= $config['pusher']['channels']['typing'] ?>'
                }
            }
        };
        
        // Global variables
        let lastMessageId = 0;
        let currentPage = 1;
        let isLoading = false;
        let replyToId = null;
        let typingTimer = null;
        let refreshTimer = null;
        let onlineUsersTimer = null;
        let typingStatusTimer = null;
        let isTyping = false;
        let shouldScrollToBottom = true;
        
        // Pusher instance
        let pusher = null;
        let chatChannel = null;
        let usersChannel = null;
        let typingChannel = null;

        // Initialize chat
        $(document).ready(function() {
            initializeChat();
            setupEventListeners();
            initializePusher();
        });
        
        function initializeChat() {
            fetchMessages();
            $('#message-input').focus();
            setupAutoResize();
        }
        
        function setupEventListeners() {
            // Form submission
            $('#chat-form').on('submit', function(e) {
                e.preventDefault();
                sendMessage();
            });
            
            // Enter key handling
            $('#message-input').on('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendMessage();
                }
            });
            
            // Auto-scroll on new messages
            $('#messages-container').on('scroll', function() {
                if ($(this).scrollTop() === 0 && !isLoading) {
                    loadMoreMessages();
                }
            });
            
            // Typing indicator
            $('#message-input').on('input', function() {
                clearTimeout(typingTimer);
                showTypingIndicator();
                typingTimer = setTimeout(hideTypingIndicator, 2000);
            });
        }
        
        function setupAutoResize() {
            const textarea = document.getElementById('message-input');
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            });
        }
        
        function fetchMessages(append = false) {
            if (isLoading) return;
            
            isLoading = true;
            
            $.get('fetch_messages.php', {
                page: currentPage,
                since: lastMessageId
            })
            .done(function(data) {
                if (append) {
                    $('#messages-container').prepend(data);
                } else {
                    $('#messages-container').html(data);
                    scrollToBottom();
                }
                updateLastMessageId();
            })
            .fail(function() {
                showError('خطا در دریافت پیام‌ها');
            })
            .always(function() {
                isLoading = false;
            });
        }
        
        function sendMessage() {
            const message = $('#message-input').val().trim();
            const replyTo = $('#reply-to').val();
            
            if (!message) return;
            
            if (message.length > CONFIG.maxMessageLength) {
                showError(`پیام نمی‌تواند بیش از ${CONFIG.maxMessageLength} کاراکتر باشد`);
                return;
            }
            
            $('#send-btn').prop('disabled', true);
            
            $.post('send_message.php', {
                message: message,
                reply_to: replyTo || null
            })
            .done(function(response) {
                const result = JSON.parse(response);
                if (result.status === 'success') {
                    $('#message-input').val('');
                    cancelReply();
                    // Immediately refresh messages to show the sent message
                    fetchMessages();
                    fetchOnlineUsers();
                    $('#message-input').css('height', 'auto');
                } else {
                    showError(result.message || 'خطa در ارسال پیام');
                }
            })
            .fail(function() {
                showError('خطا در ارسال پیام');
            })
            .always(function() {
                $('#send-btn').prop('disabled', false);
                $('#message-input').focus();
            });
        }
        
        function loadMoreMessages() {
            currentPage++;
            fetchMessages(true);
        }
        
        function updateLastMessageId() {
            const lastMessage = $('.message').last();
            if (lastMessage.length) {
                const messageId = lastMessage.data('id');
                if (messageId > lastMessageId) {
                    lastMessageId = messageId;
                }
            }
        }
        
        function replyToMessage(messageId, author, content) {
            replyToId = messageId;
            $('#reply-to').val(messageId);
            $('#reply-preview-content').html(`<strong>${author}:</strong> ${content.substring(0, 100)}${content.length > 100 ? '...' : ''}`);
            $('#reply-preview').show();
            $('#message-input').focus();
        }
        
        function cancelReply() {
            replyToId = null;
            $('#reply-to').val('');
            $('#reply-preview').hide();
        }
        
        function scrollToBottom() {
            const container = $('#messages-container');
            container.animate({
                scrollTop: container[0].scrollHeight
            }, 300);
        }
        
        function refreshMessages() {
            fetchMessages();
        }
        
        function initializePusher() {
            console.log('Initializing Pusher...');
            
            try {
                pusher = new Pusher(CONFIG.pusher.key, {
                    cluster: CONFIG.pusher.cluster,
                    encrypted: true
                });
                
                // Subscribe to channels
                chatChannel = pusher.subscribe(CONFIG.pusher.channels.chat);
                usersChannel = pusher.subscribe(CONFIG.pusher.channels.users);
                typingChannel = pusher.subscribe(CONFIG.pusher.channels.typing);
                
                // Listen for new messages
                chatChannel.bind('new-message', function(data) {
                    console.log('Pusher: New message received', data);
                    handleNewMessage(data);
                });
                
                // Listen for users updates
                usersChannel.bind('users-updated', function(data) {
                    console.log('Pusher: Users updated', data);
                    updateOnlineUsersList(data.users);
                    updateOnlineUsersCount(data.count);
                });
                
                // Listen for user joined
                usersChannel.bind('user-joined', function(data) {
                    console.log('Pusher: User joined', data);
                    // Refresh the entire users list
                    fetchOnlineUsers();
                });
                
                // Listen for user left
                usersChannel.bind('user-left', function(data) {
                    console.log('Pusher: User left', data);
                    // Refresh the entire users list
                    fetchOnlineUsers();
                });
                
                // Listen for typing status
                typingChannel.bind('typing-status', function(data) {
                    console.log('Pusher: Typing status', data);
                    // Handle typing indicator updates if needed
                });
                
                console.log('Pusher initialized successfully');
                
            } catch (error) {
                console.error('Pusher initialization failed:', error);
                console.log('Falling back to polling...');
                startAutoRefresh();
            }
        }
        
        function handleNewMessage(messageData) {
            // Don't show own messages sent from this client
            if (messageData.user_id == CONFIG.currentUserId) {
                return;
            }
            
            const container = $('#messages-container');
            const wasAtBottom = container.scrollTop() + container.innerHeight() >= container[0].scrollHeight - 100;
            
            // Create message HTML
            const messageHtml = createMessageHTML(messageData);
            
            // Append the message
            container.append(messageHtml);
            
            // Update last message ID
            if (messageData.id > lastMessageId) {
                lastMessageId = messageData.id;
            }
            
            // Auto scroll if user was at bottom
            if (wasAtBottom) {
                scrollToBottom();
            }
        }
        
        function createMessageHTML(messageData) {
            const isOwn = messageData.user_id == CONFIG.currentUserId;
            const messageClass = isOwn ? 'message own' : 'message';
            const avatar = messageData.full_name.charAt(0).toUpperCase();
            const timeAgo = formatTime(messageData.created_at);
            
            let html = `<div class="${messageClass}" data-id="${messageData.id}">`;
            
            // Avatar for other users
            if (!isOwn) {
                html += `<div class="message-avatar">${avatar}</div>`;
            }
            
            html += '<div class="message-content">';
            
            // Message header for other users
            if (!isOwn) {
                html += '<div class="message-header">';
                html += `<span class="message-author">${messageData.full_name}</span>`;
                html += `<span class="message-time">${timeAgo}</span>`;
                html += '</div>';
            }
            
            html += '<div class="message-bubble">';
            
            // Reply info if this is a reply
            if (messageData.reply_to && messageData.reply_message) {
                html += '<div class="reply-info">';
                html += `<div class="reply-author">${messageData.reply_full_name}</div>`;
                html += `<div class="reply-text">${messageData.reply_message.substring(0, 100)}${messageData.reply_message.length > 100 ? '...' : ''}</div>`;
                html += '</div>';
            }
            
            // Message content
            html += `<div class="message-text">${messageData.message.replace(/\n/g, '<br>')}`;
            
            // Edited indicator
            if (messageData.is_edited) {
                html += ' <span style="font-size: 11px; opacity: 0.7;">(ویرایش شده)</span>';
            }
            
            html += '</div>'; // message-text
            
            // Message time for own messages
            if (isOwn) {
                html += `<div style="font-size: 11px; opacity: 0.7; margin-top: 5px; text-align: left;">${timeAgo}</div>`;
            }
            
            html += '</div>'; // message-bubble
            
            // Message actions
            html += '<div class="message-actions">';
            
            if (!isOwn) {
                html += `<button class="action-btn" onclick="replyToMessage(${messageData.id}, '${messageData.full_name}', '${messageData.message.replace(/'/g, '\\\'')}')">`;
                html += '<i class="fas fa-reply"></i> پاسخ';
                html += '</button>';
            } else {
                html += `<button class="action-btn" onclick="editMessage(${messageData.id})">`;
                html += '<i class="fas fa-edit"></i> ویرایش';
                html += '</button>';
                html += `<button class="action-btn" onclick="deleteMessage(${messageData.id})">`;
                html += '<i class="fas fa-trash"></i> حذف';
                html += '</button>';
            }
            
            html += '</div>'; // message-actions
            html += '</div>'; // message-content
            
            // Avatar for own messages
            if (isOwn) {
                html += `<div class="message-avatar">${avatar}</div>`;
            }
            
            html += '</div>'; // message
            
            return html;
        }
        
        function formatTime(datetime) {
            const now = new Date();
            const messageTime = new Date(datetime);
            const diff = Math.floor((now - messageTime) / 1000);
            
            if (diff < 60) return 'الان';
            if (diff < 3600) return Math.floor(diff / 60) + ' دقیقه پیش';
            if (diff < 86400) return Math.floor(diff / 3600) + ' ساعت پیش';
            if (diff < 2592000) return Math.floor(diff / 86400) + ' روز پیش';
            
            return messageTime.toLocaleDateString('fa-IR') + ' ' + messageTime.toLocaleTimeString('fa-IR', {hour: '2-digit', minute: '2-digit'});
        }
        
        // Fallback function for when Pusher is not available
        function startAutoRefresh() {
            console.log('Starting fallback auto-refresh...');
            
            // Clear any existing timers first
            if (refreshTimer) clearInterval(refreshTimer);
            if (onlineUsersTimer) clearInterval(onlineUsersTimer);
            if (typingStatusTimer) clearInterval(typingStatusTimer);
            
            // Use a more reliable approach - check for new messages periodically
            refreshTimer = setInterval(function() {
                fetchLatestMessages();
            }, CONFIG.refreshInterval);
            
            // Refresh online users list
            onlineUsersTimer = setInterval(function() {
                fetchOnlineUsers();
            }, 5000); // Every 5 seconds
            
            // Check typing status
            typingStatusTimer = setInterval(function() {
                fetchTypingStatus();
            }, 2000); // Every 2 seconds
        }
        
        function fetchLatestMessages() {
            if (isLoading) return;
            
            console.log('Fetching latest messages with lastMessageId:', lastMessageId);
            
            isLoading = true;
            
            $.get('fetch_new_messages.php', {
                last_id: lastMessageId
            })
            .done(function(response) {
                console.log('fetchLatestMessages - Raw response:', response);
                try {
                    const result = JSON.parse(response);
                    console.log('fetchLatestMessages - Parsed response:', result);
                    
                    if (result.status === 'success' && result.count > 0) {
                        console.log('fetchLatestMessages - Found', result.count, 'new messages');
                        
                        // Store current scroll position
                        const container = $('#messages-container');
                        const wasAtBottom = container.scrollTop() + container.innerHeight() >= container[0].scrollHeight - 100;
                        
                        // Add new messages to the end
                        container.append(result.messages_html);
                        
                        // Update last message ID
                        if (result.new_message_ids.length > 0) {
                            const newLastId = Math.max(...result.new_message_ids);
                            console.log('fetchLatestMessages - Updating lastMessageId from', lastMessageId, 'to', newLastId);
                            lastMessageId = newLastId;
                        }
                        
                        // Update last message ID from DOM
                        updateLastMessageId();
                        
                        // Auto scroll if user was at bottom
                        if (wasAtBottom) {
                            scrollToBottom();
                        }
                    } else {
                        console.log('fetchLatestMessages - No new messages found');
                    }
                } catch (e) {
                    console.error('fetchLatestMessages - JSON parse error:', e);
                }
            })
            .fail(function(xhr, status, error) {
                console.error('fetchLatestMessages - AJAX Error:', status, error);
            })
            .always(function() {
                isLoading = false;
            });
        }
        
        function fetchNewMessages() {
            if (isLoading) return;
            
            console.log('Fetching new messages with lastMessageId:', lastMessageId);
            
            isLoading = true;
            
            $.get('fetch_new_messages.php', {
                last_id: lastMessageId
            })
            .done(function(response) {
                console.log('Raw response:', response);
                try {
                    const result = JSON.parse(response);
                    console.log('Parsed response:', result);
                    
                    if (result.status === 'success' && result.count > 0) {
                        console.log('Found', result.count, 'new messages');
                        
                        // Check if user is near bottom before adding messages
                        const container = $('#messages-container');
                        const isNearBottom = container.scrollTop() + container.innerHeight() >= container[0].scrollHeight - 100;
                        
                        // Add new messages smoothly
                        $('#messages-container').append(result.messages_html);
                        
                        // Update last message ID
                        if (result.new_message_ids.length > 0) {
                            const newLastId = Math.max(...result.new_message_ids);
                            console.log('Updating lastMessageId from', lastMessageId, 'to', newLastId);
                            lastMessageId = newLastId;
                        }
                        
                        // Auto scroll only if user was near bottom
                        if (isNearBottom) {
                            scrollToBottom();
                        }
                        
                        // Update the lastMessageId from the DOM as well
                        updateLastMessageId();
                    } else {
                        console.log('No new messages found');
                    }
                } catch (e) {
                    console.error('JSON parse error:', e, 'Response:', response);
                    console.error('Error details:', e.message);
                    // Fallback: do a full refresh if JSON parsing fails
                    console.log('Falling back to full message refresh');
                    fetchMessages();
                }
            })
            .fail(function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
            })
            .always(function() {
                isLoading = false;
            });
        }
        
        function fetchOnlineUsers() {
            $.get('fetch_online_users.php')
            .done(function(response) {
                const result = JSON.parse(response || '{}');
                if (result.status === 'success') {
                    updateOnlineUsersList(result.users);
                    updateOnlineUsersCount(result.count);
                }
            })
            .fail(function() {
                console.error('خطا در دریافت لیست کاربران آنلاین');
            });
        }
        
        function updateOnlineUsersList(users) {
            let html = '';
            users.forEach(function(user) {
                const avatar = user.full_name.charAt(0).toUpperCase();
                html += `
                    <div class="user-item">
                        <div class="avatar">${avatar}</div>
                        <div class="name">${user.full_name}</div>
                        <div class="online-indicator"></div>
                    </div>
                `;
            });
            $('#online-users-list').html(html);
            $('#modal-users-list').html(html);
        }
        
        function updateOnlineUsersCount(count) {
            $('.chat-stats span:first').html(`<i class="fas fa-users"></i> ${count} آنلاین`);
            $('#online-count-badge').text(count);
            $('#modal-users-count').text(count);
        }
        
        function sendTypingStatus(typing) {
            if (isTyping !== typing) {
                isTyping = typing;
                $.post('typing_status.php', {
                    is_typing: typing
                });
            }
        }
        
        function fetchTypingStatus() {
            $.get('typing_status.php')
            .done(function(response) {
                const result = JSON.parse(response);
                if (result.status === 'success') {
                    updateTypingIndicator(result.typing_users);
                }
            })
            .fail(function() {
                console.error('خطا در دریافت وضعیت تایپ');
            });
        }
        
        function updateTypingIndicator(typingUsers) {
            const indicator = $('#typing-indicator');
            
            if (typingUsers.length > 0) {
                let message = '';
                if (typingUsers.length === 1) {
                    message = `${typingUsers[0].full_name} در حال تایپ است...`;
                } else if (typingUsers.length === 2) {
                    message = `${typingUsers[0].full_name} و ${typingUsers[1].full_name} در حال تایپ هستند...`;
                } else {
                    message = `${typingUsers.length} نفر در حال تایپ هستند...`;
                }
                
                indicator.html(`<i class="fas fa-ellipsis-h pulse"></i> ${message}`);
                indicator.show();
            } else {
                indicator.hide();
            }
        }
        
        function showTypingIndicator() {
            sendTypingStatus(true);
        }
        
        function hideTypingIndicator() {
            sendTypingStatus(false);
        }
        
        function showError(message) {
            // Simple error display - you can enhance this
            alert(message);
        }
        
        // Initialize Emoji Picker
        let emojiPickerElement = null;
        let isEmojiPickerInitialized = false;
        
        function initEmojiPicker() {
            if (!isEmojiPickerInitialized) {
                emojiPickerElement = document.getElementById('emoji-picker');
                
                // Set up emoji picker properties
                emojiPickerElement.locale = 'en';
                emojiPickerElement.dataSource = 'https://cdn.jsdelivr.net/npm/emoji-picker-element-data@^1/en/emojibase/data.json';
                
                // Configure picker options
                emojiPickerElement.customEmoji = [];
                
                // Wait for the picker to load, then hide search and flags
                setTimeout(() => {
                    // Hide search input
                    const searchWrapper = emojiPickerElement.shadowRoot?.querySelector('.search-wrapper');
                    if (searchWrapper) {
                        searchWrapper.style.display = 'none';
                    }
                    
                    // Hide flags category tab
                    const flagsTab = emojiPickerElement.shadowRoot?.querySelector('button[data-category="flags"]');
                    if (flagsTab) {
                        flagsTab.style.display = 'none';
                    }
                    
                    // Hide flags category content
                    const flagsCategory = emojiPickerElement.shadowRoot?.querySelector('.category[data-category="flags"]');
                    if (flagsCategory) {
                        flagsCategory.style.display = 'none';
                    }
                }, 500);
                
                // Disable search functionality
                emojiPickerElement.showSearch = false;
                
                // Filter out flags category
                emojiPickerElement.customCategorySorting = (a, b) => {
                    // Remove flags category
                    if (a === 'flags') return 1;
                    if (b === 'flags') return -1;
                    return 0;
                };
                
                // Listen for emoji selection
                emojiPickerElement.addEventListener('emoji-click', event => {
                    const emoji = event.detail.emoji;
                    const input = $('#message-input')[0];
                    const currentValue = input.value;
                    const cursorPos = input.selectionStart;
                    const newValue = currentValue.slice(0, cursorPos) + emoji.unicode + currentValue.slice(cursorPos);
                    
                    input.value = newValue;
                    input.selectionStart = input.selectionEnd = cursorPos + emoji.unicode.length;
                    
                    // Trigger input event for auto-resize
                    $(input).trigger('input');
                    
                    // Hide picker and focus input
                    hideEmojiPicker();
                    input.focus();
                });
                
                isEmojiPickerInitialized = true;
            }
        }
        
        function toggleEmojiPicker() {
            const container = $('#emoji-picker-container');
            
            if (container.hasClass('show')) {
                hideEmojiPicker();
            } else {
                showEmojiPicker();
            }
        }
        
        function showEmojiPicker() {
            initEmojiPicker();
            const container = $('#emoji-picker-container');
            const btn = $('#emoji-btn');
            
            container.addClass('show');
            btn.css('background', 'var(--primary-color)').css('color', 'white');
            
            // Close picker when clicking outside
            setTimeout(() => {
                $(document).on('click.emoji-picker', function(e) {
                    if (!$(e.target).closest('#emoji-picker-container, #emoji-btn').length) {
                        hideEmojiPicker();
                    }
                });
            }, 100);
        }
        
        function hideEmojiPicker() {
            const container = $('#emoji-picker-container');
            const btn = $('#emoji-btn');
            
            container.removeClass('show');
            btn.css('background', '').css('color', '');
            
            // Remove click listener
            $(document).off('click.emoji-picker');
        }
        
        function logout() {
            if (confirm('آیا مطمئن هستید که می‌خواهید خارج شوید؟')) {
                clearInterval(refreshTimer);
                $.post('logout.php').always(function() {
                    window.location.href = 'login.php';
                });
            }
        }
        
        // Handle page visibility
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(refreshTimer);
                clearInterval(onlineUsersTimer);
                clearInterval(typingStatusTimer);
                hideTypingIndicator();
            } else {
                startAutoRefresh();
                fetchMessages();
                fetchOnlineUsers();
            }
        });
        
        // Handle page unload
        window.addEventListener('beforeunload', function() {
            clearInterval(refreshTimer);
            clearInterval(onlineUsersTimer);
            clearInterval(typingStatusTimer);
            hideTypingIndicator();
            // Update user offline status
            navigator.sendBeacon('update_status.php', 'offline=1');
        });
        
        // Mobile Users Modal Functions
        function toggleUsersModal() {
            const modal = $('#users-modal');
            if (modal.hasClass('show')) {
                closeUsersModal();
            } else {
                openUsersModal();
            }
        }
        
        function openUsersModal() {
            $('#users-modal').addClass('show');
            $('body').css('overflow', 'hidden');
            // Refresh users list when opening modal
            fetchOnlineUsers();
            // Add bounce animation to button
            $('.mobile-users-btn').addClass('bounce');
            setTimeout(() => {
                $('.mobile-users-btn').removeClass('bounce');
            }, 1000);
        }
        
        function closeUsersModal(event) {
            if (!event || event.target === event.currentTarget) {
                $('#users-modal').removeClass('show');
                $('body').css('overflow', 'auto');
            }
        }
        
        // Close modal with escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeUsersModal();
            }
        });
        
        // Enhanced message sending with better UX
        function sendMessage() {
            const message = $('#message-input').val().trim();
            const replyTo = $('#reply-to').val();
            
            if (!message) return;
            
            if (message.length > CONFIG.maxMessageLength) {
                showError(`پیام نمی‌تواند بیش از ${CONFIG.maxMessageLength} کاراکتر باشد`);
                return;
            }
            
            const sendBtn = $('#send-btn');
            const originalHtml = sendBtn.html();
            
            // Show loading state
            sendBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.post('send_message.php', {
                message: message,
                reply_to: replyTo || null
            })
            .done(function(response) {
                const result = JSON.parse(response);
                if (result.status === 'success') {
                    $('#message-input').val('');
                    cancelReply();
                    // Immediately refresh messages to show the sent message
                    fetchMessages();
                    fetchOnlineUsers();
                    $('#message-input').css('height', 'auto');
                    
                    // Success feedback
                    sendBtn.html('<i class="fas fa-check"></i>').css('background', 'var(--success-color)');
                    setTimeout(() => {
                        sendBtn.html(originalHtml).css('background', 'var(--primary-color)');
                    }, 1000);
                } else {
                    showError(result.message || 'خطا در ارسال پیام');
                    sendBtn.html(originalHtml);
                }
            })
            .fail(function() {
                showError('خطا در ارسال پیام');
                sendBtn.html(originalHtml);
            })
            .always(function() {
                sendBtn.prop('disabled', false);
                $('#message-input').focus();
            });
        }
    </script>
</body>
</html>
