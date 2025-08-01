<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';
require 'app/models/User.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);
$userModel = new User($database);

// Update current user's online status
$userModel->updateUserOnlineStatus($_SESSION['user_id'], true);

// Get online users
$onlineUsers = $userModel->getOnlineUsers();

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'users' => $onlineUsers,
    'count' => count($onlineUsers)
]);
