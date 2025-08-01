<?php
/**
 * Chat Room Application Configuration
 */

return [
    // Database Configuration
    'database' => [
        'database_type' => 'mysql',
        'database_name' => 'chatplus',
        'server' => 'localhost',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'port' => 3306
    ],

    // Application Settings
    'app' => [
        'name' => 'چت روم مدرن',
        'version' => '1.0.0',
        'timezone' => 'Asia/Tehran',
        'locale' => 'fa_IR',
        'rtl' => true,
        'debug' => true
    ],

    // Chat Settings
    'chat' => [
        'refresh_interval' => 2000, // milliseconds
        'messages_per_page' => 30,
        'max_message_length' => 1000,
        'auto_scroll_threshold' => 100, // pixels from bottom
        'typing_timeout' => 3000, // milliseconds
        'online_timeout' => 300 // seconds
    ],

    // UI Settings
    'ui' => [
        'font_family' => 'Vazirmatn',
        'primary_color' => '#0084ff',
        'secondary_color' => '#f0f2f5',
        'success_color' => '#42b883',
        'warning_color' => '#f39c12',
        'danger_color' => '#e74c3c'
    ],

    // Rate Limiting
    'rate_limit' => [
        'messages_per_minute' => 30,
        // 'login_attempts_per_hour' => 10
    ],

    // Pusher Settings (WebSocket Real-time)
    'pusher' => [
        'app_id' => 'your_app_id',
        'key' => 'your_key',
        'secret' => 'your_secret',
        'cluster' => 'your_cluster', // e.g., 'eu', 'us2', 'ap1'
        'use_tls' => true,
        'channels' => [
            'chat' => 'chat-room',
            'users' => 'online-users',
            'typing' => 'typing-status'
        ]
    ]
];
