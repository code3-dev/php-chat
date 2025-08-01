<?php

class User {
    private $database;
    
    public function __construct($database) {
        $this->database = $database;
    }
    
    /**
     * Get user by username
     */
    public function getUserByUsername($username) {
        return $this->database->get('users', '*', ['username' => $username]);
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($id) {
        return $this->database->get('users', '*', ['id' => $id]);
    }
    
    /**
     * Create new user
     */
    public function createUser($username, $fullName, $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $this->database->insert('users', [
            'username' => $username,
            'full_name' => $fullName,
            'password' => $hashedPassword,
            'is_online' => 1,
            'last_seen' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return $this->database->id();
    }
    
    /**
     * Authenticate user
     */
    public function authenticateUser($username, $password) {
        $user = $this->getUserByUsername($username);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }
    
    /**
     * Update user online status
     */
    public function updateUserOnlineStatus($userId, $isOnline) {
        return $this->database->update('users', [
            'is_online' => $isOnline ? 1 : 0,
            'last_seen' => date('Y-m-d H:i:s')
        ], ['id' => $userId]);
    }
    
    /**
     * Get online users
     */
    public function getOnlineUsers() {
        return $this->database->select('users', ['id', 'username', 'full_name', 'avatar'], [
            'is_online' => 1,
            'ORDER' => ['last_seen' => 'DESC']
        ]);
    }
    
    /**
     * Update user profile
     */
    public function updateUserProfile($userId, $data) {
        $updateData = [];
        
        if (isset($data['full_name'])) {
            $updateData['full_name'] = $data['full_name'];
        }
        
        if (isset($data['avatar'])) {
            $updateData['avatar'] = $data['avatar'];
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            return $this->database->update('users', $updateData, ['id' => $userId]);
        }
        
        return false;
    }
    
    /**
     * Change user password
     */
    public function changePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        return $this->database->update('users', [
            'password' => $hashedPassword,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $userId]);
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats($userId) {
        $messageCount = $this->database->count('messages', ['user_id' => $userId]);
        $user = $this->getUserById($userId);
        
        return [
            'message_count' => $messageCount,
            'member_since' => $user['created_at'],
            'last_seen' => $user['last_seen'],
            'is_online' => $user['is_online']
        ];
    }
}
