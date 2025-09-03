# Wedding RSVP Database Configuration
# Copy this file to config.php and update with your actual database credentials

<?php
/**
 * Database Configuration for Wedding RSVP System
 * 
 * Update these values with your actual database credentials
 */

return [
    // Database Settings
    'database' => [
        'host' => 'sql312.infinityfree.com',
        'port' => '3306',
        'dbname' => 'if0_39826300_amir',
        'username' => 'if0_39826300', // Change this
        'password' => 'N40pNJxkMqvX7Aq', // Change this
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    ],
    
    // Security Settings
    'security' => [
        'allowed_origins' => [
            'https://amirindah.lovestoblog.com',
            'http://amirindah.lovestoblog.com',
            'http://localhost:3000', // For development
        ],
        'rate_limit' => [
            'rsvp_per_hour' => 5, // Max RSVP submissions per IP per hour
            'wishes_per_hour' => 10, // Max wishes per IP per hour
        ],
        'csrf_protection' => true,
    ],
    
    // Email Settings (optional - for notifications)
    'email' => [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_username' => 'asifqolby7@gmail.com',
        'smtp_password' => 'your-app-password',
        'from_email' => 'asifqolby7@gmail.com',
        'from_name' => 'Amir & Indah Wedding',
        'admin_email' => 'asifqolby7@gmail.com',
        'notify_on_rsvp' => true,
        'notify_on_wish' => false,
    ],
    
    // Wedding Details
    'wedding' => [
        'couple_names' => 'Amir & Indah',
        'wedding_date' => '2025-10-10',
        'venue' => 'Gedung Balai Diponegoro',
        'timezone' => 'Asia/Jakarta',
    ],
    
    // Application Settings
    'app' => [
        'debug' => false, // Set to false in production
        'log_file' => '../logs/wedding_app.log',
        'max_wish_length' => 1000,
        'max_guest_name_length' => 255,
        'pagination_limit' => 10,
    ]
];
?>
