<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use Pusher\Pusher;

class PusherService {
    private $pusher;
    private $config;
    
    public function __construct($config) {
        $this->config = $config;
        
        $this->pusher = new Pusher(
            $config['pusher']['key'],
            $config['pusher']['secret'],
            $config['pusher']['app_id'],
            [
                'cluster' => $config['pusher']['cluster'],
                'useTLS' => $config['pusher']['use_tls']
            ]
        );
    }
    
    /**
     * Broadcast new message to all connected clients
     */
    public function broadcastNewMessage($messageData) {
        try {
            $this->pusher->trigger(
                $this->config['pusher']['channels']['chat'],
                'new-message',
                $messageData
            );
            return true;
        } catch (Exception $e) {
            error_log('Pusher Error (new-message): ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Broadcast online users update
     */
    public function broadcastOnlineUsers($users) {
        try {
            $this->pusher->trigger(
                $this->config['pusher']['channels']['users'],
                'users-updated',
                [
                    'users' => $users,
                    'count' => count($users)
                ]
            );
            return true;
        } catch (Exception $e) {
            error_log('Pusher Error (users-updated): ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Broadcast user joined
     */
    public function broadcastUserJoined($user) {
        try {
            $this->pusher->trigger(
                $this->config['pusher']['channels']['users'],
                'user-joined',
                [
                    'user' => $user,
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            );
            return true;
        } catch (Exception $e) {
            error_log('Pusher Error (user-joined): ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Broadcast user left
     */
    public function broadcastUserLeft($user) {
        try {
            $this->pusher->trigger(
                $this->config['pusher']['channels']['users'],
                'user-left',
                [
                    'user' => $user,
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            );
            return true;
        } catch (Exception $e) {
            error_log('Pusher Error (user-left): ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Broadcast typing status
     */
    public function broadcastTypingStatus($userId, $userName, $isTyping) {
        try {
            $this->pusher->trigger(
                $this->config['pusher']['channels']['typing'],
                'typing-status',
                [
                    'user_id' => $userId,
                    'user_name' => $userName,
                    'is_typing' => $isTyping,
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            );
            return true;
        } catch (Exception $e) {
            error_log('Pusher Error (typing-status): ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get Pusher authentication for private channels
     */
    public function authenticate($socketId, $channelName) {
        try {
            return $this->pusher->authorizeChannel($channelName, $socketId);
        } catch (Exception $e) {
            error_log('Pusher Auth Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get Pusher authentication for presence channels
     */
    public function authenticatePresence($socketId, $channelName, $userData) {
        try {
            return $this->pusher->authorizePresenceChannel($channelName, $socketId, $userData);
        } catch (Exception $e) {
            error_log('Pusher Presence Auth Error: ' . $e->getMessage());
            return false;
        }
    }
}
