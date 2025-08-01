<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/User.php';
require 'app/services/PusherService.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$userModel = new User($database);
$pusherService = new PusherService($config);

// Handle beacon requests (for page unload)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    parse_str($input, $data);
    
    if (isset($data['offline']) && $data['offline'] == '1') {
        // Get user info before updating status
        $user = $userModel->getUserById($_SESSION['user_id']);
        
        // Update user offline status
        $userModel->updateUserOnlineStatus($_SESSION['user_id'], false);
        
        // Broadcast user left event
        $pusherService->broadcastUserLeft($user);
        
        // Broadcast updated online users list
        $onlineUsers = $userModel->getOnlineUsers();
        $pusherService->broadcastOnlineUsers($onlineUsers);
        
        exit;
    }
}

// Handle regular status updates
$isOnline = isset($_POST['online']) ? (bool)$_POST['online'] : true;

// Get user info before updating status
$user = $userModel->getUserById($_SESSION['user_id']);

// Update user online status
$userModel->updateUserOnlineStatus($_SESSION['user_id'], $isOnline);

// Broadcast user status change
if ($isOnline) {
    $pusherService->broadcastUserJoined($user);
} else {
    $pusherService->broadcastUserLeft($user);
}

// Broadcast updated online users list
$onlineUsers = $userModel->getOnlineUsers();
$pusherService->broadcastOnlineUsers($onlineUsers);

header('Content-Type: application/json');
echo json_encode(['status' => 'success']);
