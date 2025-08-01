<?php

class Chat {
    private $database;
    private $config;
    
    public function __construct($database, $config = null) {
        $this->database = $database;
        $this->config = $config ?: require dirname(__DIR__) . '/config/app.php';
    }
    
    /**
     * Send a message
     */
    public function sendMessage($userId, $message, $replyTo = null) {
        $message = trim($message);
        
        if (empty($message)) {
            return false;
        }
        
        // Check message length
        if (strlen($message) > $this->config['chat']['max_message_length']) {
            return false;
        }
        
        $data = [
            'user_id' => $userId,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        if ($replyTo) {
            $data['reply_to'] = $replyTo;
        }
        
        $this->database->insert('messages', $data);
        return $this->database->id();
    }
    
    /**
     * Get messages with pagination
     */
    public function getMessages($page = 1, $limit = null) {
        $limit = $limit ?: $this->config['chat']['messages_per_page'];
        $offset = ($page - 1) * $limit;
        
        return $this->database->select(
            'messages',
            [
                "[>]users" => ["user_id" => "id"],
                "[>]messages(reply_msg)" => ["reply_to" => "id"],
                "[>]users(reply_user)" => ["reply_msg.user_id" => "id"]
            ],
            [
                'messages.id',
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
                "ORDER" => ["messages.created_at" => "DESC"],
                "LIMIT" => [$offset, $limit]
            ]
        );
    }
    
    /**
     * Get latest messages (for AJAX refresh)
     */
    public function getLatestMessages($limit = null, $since = null) {
        $limit = $limit ?: $this->config['chat']['messages_per_page'];
        
        $where = [];
        if ($since) {
            $where['messages.created_at[>]'] = $since;
        }
        
        $where["ORDER"] = ["messages.created_at" => "DESC"];
        $where["LIMIT"] = $limit;
        
        return $this->database->select(
            'messages',
            [
                "[>]users" => ["user_id" => "id"],
                "[>]messages(reply_msg)" => ["reply_to" => "id"],
                "[>]users(reply_user)" => ["reply_msg.user_id" => "id"]
            ],
            [
                'messages.id',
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
            $where
        );
    }
    
    /**
     * Get message by ID
     */
    public function getMessageById($messageId) {
        return $this->database->get(
            'messages',
            [
                "[>]users" => ["user_id" => "id"]
            ],
            [
                'messages.id',
                'messages.message',
                'messages.reply_to',
                'messages.message_type',
                'messages.file_path',
                'messages.is_edited',
                'messages.created_at',
                'users.username',
                'users.full_name',
                'users.avatar'
            ],
            ['messages.id' => $messageId]
        );
    }
    
    /**
     * Edit message
     */
    public function editMessage($messageId, $userId, $newMessage) {
        $message = $this->database->get('messages', '*', [
            'id' => $messageId,
            'user_id' => $userId
        ]);
        
        if (!$message) {
            return false;
        }
        
        return $this->database->update('messages', [
            'message' => $newMessage,
            'is_edited' => 1,
            'edited_at' => date('Y-m-d H:i:s')
        ], [
            'id' => $messageId,
            'user_id' => $userId
        ]);
    }
    
    /**
     * Delete message
     */
    public function deleteMessage($messageId, $userId) {
        return $this->database->delete('messages', [
            'id' => $messageId,
            'user_id' => $userId
        ]);
    }
    
    /**
     * Get message count for pagination
     */
    public function getMessageCount() {
        return $this->database->count('messages');
    }
    
    /**
     * Search messages
     */
    public function searchMessages($query, $limit = 50) {
        return $this->database->select(
            'messages',
            [
                "[>]users" => ["user_id" => "id"]
            ],
            [
                'messages.id',
                'messages.message',
                'messages.created_at',
                'users.username',
                'users.full_name'
            ],
            [
                'messages.message[~]' => $query,
                "ORDER" => ["messages.created_at" => "DESC"],
                "LIMIT" => $limit
            ]
        );
    }
    
    /**
     * Get user's message count
     */
    public function getUserMessageCount($userId) {
        return $this->database->count('messages', ['user_id' => $userId]);
    }
    
    /**
     * Get chat statistics
     */
    public function getChatStats() {
        $totalMessages = $this->database->count('messages');
        $totalUsers = $this->database->count('users');
        $onlineUsers = $this->database->count('users', ['is_online' => 1]);
        
        $lastMessage = $this->database->get(
            'messages',
            [
                "[>]users" => ["user_id" => "id"]
            ],
            [
                'messages.created_at',
                'users.username'
            ],
            ["ORDER" => ["messages.created_at" => "DESC"]]
        );
        
        return [
            'total_messages' => $totalMessages,
            'total_users' => $totalUsers,
            'online_users' => $onlineUsers,
            'last_message' => $lastMessage
        ];
    }
}
