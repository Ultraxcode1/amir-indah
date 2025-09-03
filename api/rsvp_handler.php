<?php
/**
 * Wedding RSVP API Handler
 * For Amir & Indah Wedding Website
 * 
 * This file handles RSVP submissions and wedding wishes
 */

// Load configuration
$config = require_once '../config/config.php';

// CORS headers with proper domain validation
$allowed_origins = $config['security']['allowed_origins'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
}
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-Requested-With");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit(0);
}

// Database configuration from config file
$db_config = $config['database'];
$email_config = $config['email'];

// Database connection
try {
    $pdo = new PDO(
        "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}", 
        $db_config['username'], 
        $db_config['password'],
        $db_config['options']
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

// Helper functions
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function getClientIP() {
    $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            return trim($ips[0]);
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function getUserAgent() {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

function sendEmailNotification($type, $data) {
    global $email_config, $config;
    
    if (!$email_config['notify_on_rsvp'] && $type === 'rsvp') return;
    if (!$email_config['notify_on_wish'] && $type === 'wish') return;
    
    $to = $email_config['admin_email'];
    $from = $email_config['from_email'];
    $from_name = $email_config['from_name'];
    $website_url = 'https://amirindah.lovestoblog.com';
    
    if ($type === 'rsvp') {
        $subject = "New RSVP Response - {$data['guest_name']}";
        $attendance_status = $data['attendance'] === 'hadir' ? 'AKAN HADIR' : 'TIDAK DAPAT HADIR';
        
        $message = "
        <html>
        <head><title>New RSVP Response</title></head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                <h2 style='color: #8B7355; text-align: center;'>💌 New RSVP Response</h2>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <p><strong>📝 Nama Tamu:</strong> {$data['guest_name']}</p>
                    <p><strong>✅ Status Kehadiran:</strong> <span style='color: " . ($data['attendance'] === 'hadir' ? '#28a745' : '#dc3545') . "; font-weight: bold;'>{$attendance_status}</span></p>
                    <p><strong>👥 Jumlah Tamu:</strong> {$data['guest_count']} orang</p>
                    " . (!empty($data['email']) ? "<p><strong>📧 Email:</strong> {$data['email']}</p>" : "") . "
                    " . (!empty($data['phone']) ? "<p><strong>📱 Telepon:</strong> {$data['phone']}</p>" : "") . "
                    <p><strong>🕒 Waktu:</strong> " . date('d M Y H:i:s') . "</p>
                </div>
                <p style='text-align: center; color: #666; font-size: 0.9em;'>
                    Notifikasi dari website undangan: <a href='{$website_url}'>{$website_url}</a>
                </p>
            </div>
        </body>
        </html>
        ";
        
    } elseif ($type === 'wish') {
        $subject = "New Wedding Wish - {$data['guest_name']}";
        $message = "
        <html>
        <head><title>New Wedding Wish</title></head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                <h2 style='color: #8B7355; text-align: center;'>💕 New Wedding Wish</h2>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                    <p><strong>📝 Dari:</strong> {$data['guest_name']}</p>
                    <div style='background: white; padding: 15px; border-left: 4px solid #DAA520; margin: 15px 0;'>
                        <p><strong>💌 Ucapan:</strong></p>
                        <p style='font-style: italic;'>\"{$data['wish_message']}\"</p>
                    </div>
                    <p><strong>🕒 Waktu:</strong> " . date('d M Y H:i:s') . "</p>
                </div>
                <p style='text-align: center; color: #666; font-size: 0.9em;'>
                    Notifikasi dari website undangan: <a href='{$website_url}'>{$website_url}</a>
                </p>
            </div>
        </body>
        </html>
        ";
    }
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        "From: {$from_name} <{$from}>",
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Send email
    @mail($to, $subject, $message, implode("\r\n", $headers));
}

// Main API handler
switch ($action) {
    case 'submit_rsvp':
        handleRSVPSubmission($pdo, $input);
        break;
    
    case 'submit_wish':
        handleWishSubmission($pdo, $input);
        break;
    
    case 'get_wishes':
        getWishes($pdo);
        break;
    
    case 'get_stats':
        getStats($pdo);
        break;
    
    case 'get_rsvp_stats':
        getRSVPStats($pdo);
        break;
    
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Handle RSVP Submission (combined RSVP + Wish)
 */
function handleRSVPSubmission($pdo, $input) {
    try {
        // Validate required fields
        if (empty($input['guest_name']) || empty($input['attendance']) || empty($input['wish_message'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nama, status kehadiran, dan ucapan wajib diisi']);
            return;
        }

        // Sanitize input data
        $guestName = sanitizeInput($input['guest_name']);
        $attendance = sanitizeInput($input['attendance']);
        $guestCount = (int)($input['guest_count'] ?? 1);
        $email = !empty($input['email']) ? sanitizeInput($input['email']) : null;
        $phone = !empty($input['phone']) ? sanitizeInput($input['phone']) : null;
        $wishMessage = sanitizeInput($input['wish_message']);
        $clientIP = getClientIP();
        $userAgent = getUserAgent();
        
        // Validate attendance value
        if (!in_array($attendance, ['hadir', 'tidak-hadir'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Status kehadiran tidak valid']);
            return;
        }

        // Validate guest count
        if ($guestCount < 1 || $guestCount > 5) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Jumlah tamu harus antara 1-5 orang']);
            return;
        }

        // Check for duplicate submission (same guest name in last 24 hours)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM rsvp_responses 
            WHERE guest_name = ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute([$guestName]);
        if ($stmt->fetchColumn() > 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Anda sudah mengirim RSVP dalam 24 jam terakhir']);
            return;
        }

        // Start transaction
        $pdo->beginTransaction();

        // Insert RSVP response
        $stmt = $pdo->prepare("
            INSERT INTO rsvp_responses (guest_name, attendance, guest_count, email, phone, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$guestName, $attendance, $guestCount, $email, $phone, $clientIP, $userAgent]);

        // Insert wish
        $stmt = $pdo->prepare("
            INSERT INTO guest_wishes (guest_name, wish_message, ip_address, user_agent)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$guestName, $wishMessage, $clientIP, $userAgent]);

        // Commit transaction
        $pdo->commit();

        // Send notification email
        sendEmailNotification('rsvp', [
            'guest_name' => $guestName,
            'attendance' => $attendance,
            'guest_count' => $guestCount,
            'email' => $email,
            'phone' => $phone,
            'wish_message' => $wishMessage
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'RSVP dan ucapan berhasil dikirim. Terima kasih!'
        ]);

    } catch (Exception $e) {
        $pdo->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server']);
        error_log("RSVP Submission Error: " . $e->getMessage());
    }
}
        
        if ($stmt->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'RSVP already submitted recently. Please wait 24 hours before resubmitting.']);
            return;
        }

        // Insert RSVP response
        $stmt = $pdo->prepare("
            INSERT INTO rsvp_responses (
                guest_name, attendance, guest_count, email, phone, 
                ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $guestName,
            $attendance,
            $guestCount,
            $email,
            $phone,
            getClientIP(),
            getUserAgent()
        ]);

        if ($result) {
            // Send email notification
            sendEmailNotification('rsvp', [
                'guest_name' => $guestName,
                'attendance' => $attendance,
                'guest_count' => $guestCount,
                'email' => $email,
                'phone' => $phone
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'RSVP submitted successfully',
                'data' => [
                    'guest_name' => $guestName,
                    'attendance' => $attendance,
                    'guest_count' => $guestCount
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to submit RSVP']);
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Server error occurred']);
        error_log("RSVP Submission Error: " . $e->getMessage());
    }
}

/**
 * Handle Wedding Wish Submission
 */
function handleWishSubmission($pdo, $input) {
    try {
        // Validate required fields
        if (empty($input['wishName']) || empty($input['wishMessage'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Name and message are required']);
            return;
        }

        // Sanitize input data
        $guestName = sanitizeInput($input['wishName']);
        $wishMessage = sanitizeInput($input['wishMessage']);

        // Basic message length validation
        if (strlen($wishMessage) > 1000) {
            http_response_code(400);
            echo json_encode(['error' => 'Message is too long (max 1000 characters)']);
            return;
        }

        // Insert wedding wish
        $stmt = $pdo->prepare("
            INSERT INTO guest_wishes (
                guest_name, wish_message, ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            $guestName,
            $wishMessage,
            getClientIP(),
            getUserAgent()
        ]);

        if ($result) {
            // Send email notification (optional - currently disabled)
            sendEmailNotification('wish', [
                'guest_name' => $guestName,
                'wish_message' => $wishMessage
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Wedding wish submitted successfully',
                'data' => [
                    'guest_name' => $guestName,
                    'wish_message' => $wishMessage
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to submit wedding wish']);
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Server error occurred']);
        error_log("Wish Submission Error: " . $e->getMessage());
    }
}

/**
 * Get Wedding Wishes
 */
function getWishes($pdo) {
    try {
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 10);
        $offset = ($page - 1) * $limit;

        // Get total count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM guest_wishes WHERE is_approved = 1");
        $stmt->execute();
        $totalCount = $stmt->fetchColumn();

        // Get wishes with pagination
        $stmt = $pdo->prepare("
            SELECT guest_name, wish_message, created_at
            FROM guest_wishes 
            WHERE is_approved = 1
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $wishes = $stmt->fetchAll();

        $hasMore = ($offset + $limit) < $totalCount;

        echo json_encode([
            'success' => true,
            'data' => [
                'wishes' => $wishes,
                'has_more' => $hasMore,
                'total_count' => (int)$totalCount,
                'current_page' => $page,
                'per_page' => $limit
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal memuat ucapan']);
        error_log("Get Wishes Error: " . $e->getMessage());
    }
}

/**
 * Get RSVP Statistics
 */
function getRSVPStats($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_responses,
                SUM(CASE WHEN attendance = 'hadir' THEN 1 ELSE 0 END) as attending,
                SUM(CASE WHEN attendance = 'tidak-hadir' THEN 1 ELSE 0 END) as not_attending,
                SUM(CASE WHEN attendance = 'hadir' THEN guest_count ELSE 0 END) as total_guests_attending,
                ROUND((SUM(CASE WHEN attendance = 'hadir' THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0)) * 100, 2) as attendance_percentage
            FROM rsvp_responses
        ");
        $stmt->execute();
        $stats = $stmt->fetch();

        echo json_encode([
            'success' => true,
            'data' => [
                'total_responses' => (int)$stats['total_responses'],
                'attending' => (int)$stats['attending'],
                'not_attending' => (int)$stats['not_attending'],
                'total_guests_attending' => (int)$stats['total_guests_attending'],
                'attendance_percentage' => (float)$stats['attendance_percentage']
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve RSVP statistics']);
        error_log("Get RSVP Stats Error: " . $e->getMessage());
    }
}

/**
 * Get Combined Statistics
 */
function getStats($pdo) {
    try {
        // Get RSVP stats
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_responses,
                SUM(CASE WHEN attendance = 'hadir' THEN 1 ELSE 0 END) as attending,
                SUM(CASE WHEN attendance = 'tidak-hadir' THEN 1 ELSE 0 END) as not_attending,
                SUM(CASE WHEN attendance = 'hadir' THEN guest_count ELSE 0 END) as total_guests
            FROM rsvp_responses
        ");
        $stmt->execute();
        $rsvpStats = $stmt->fetch();

        // Get wishes count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM guest_wishes WHERE is_approved = 1");
        $stmt->execute();
        $totalWishes = $stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'data' => [
                'total_wishes' => (int)$totalWishes,
                'total_attending' => (int)$rsvpStats['attending'],
                'total_not_attending' => (int)$rsvpStats['not_attending'],
                'total_guests' => (int)$rsvpStats['total_guests'],
                'total_responses' => (int)$rsvpStats['total_responses']
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal memuat statistik']);
        error_log("Get Stats Error: " . $e->getMessage());
    }
}
?>
