<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/User.php';
require 'app/services/PusherService.php';

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$userModel = new User($database);
$pusherService = new PusherService($config);

// Update user offline status if logged in
if (isset($_SESSION['user_id'])) {
    // Get user info before updating status
    $user = $userModel->getUserById($_SESSION['user_id']);
    
    // Update user offline status
    $userModel->updateUserOnlineStatus($_SESSION['user_id'], false);
    
    // Broadcast user left event
    $pusherService->broadcastUserLeft($user);
    
    // Broadcast updated online users list
    $onlineUsers = $userModel->getOnlineUsers();
    $pusherService->broadcastOnlineUsers($onlineUsers);
}

// Destroy session
session_destroy();

// Clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Return JSON response for AJAX calls
header('Content-Type: application/json');
echo json_encode(['status' => 'success', 'message' => 'خروج موفقیت‌آمیز']);
