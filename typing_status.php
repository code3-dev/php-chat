<?php
session_start();
require 'app/config/app.php';
require 'app/core/Medoo.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$config = require 'app/config/app.php';
$database = new Medoo($config['database']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update typing status
    $isTyping = isset($_POST['is_typing']) ? (bool)$_POST['is_typing'] : false;
    $userId = $_SESSION['user_id'];
    
    // Create/update typing status in a simple way using cache files
    $typingFile = 'cache/typing_' . $userId . '.tmp';
    
    if (!file_exists('cache')) {
        mkdir('cache', 0755, true);
    }
    
    if ($isTyping) {
        file_put_contents($typingFile, time());
    } else {
        if (file_exists($typingFile)) {
            unlink($typingFile);
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    
} else {
    // Get currently typing users (exclude current user)
    $typingUsers = [];
    $currentTime = time();
    $currentUserId = $_SESSION['user_id'];
    
    if (file_exists('cache')) {
        $files = glob('cache/typing_*.tmp');
        foreach ($files as $file) {
            $lastTyping = (int)file_get_contents($file);
            
            // Consider user typing if last activity was within 3 seconds
            if (($currentTime - $lastTyping) <= 3) {
                $userId = str_replace(['cache/typing_', '.tmp'], '', $file);
                
                // Don't include current user
                if ($userId != $currentUserId) {
                    // Get user info
                    $user = $database->get('users', ['id', 'full_name'], ['id' => $userId]);
                    if ($user) {
                        $typingUsers[] = $user;
                    }
                }
            } else {
                // Clean up old typing files
                unlink($file);
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'typing_users' => $typingUsers
    ]);
}
