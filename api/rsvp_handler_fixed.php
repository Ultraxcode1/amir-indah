<?php
/**
 * Wedding RSVP API Handler - Standalone Version
 * For Amir & Indah Wedding Website
 */

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// CORS headers
$allowed_origins = [
    'https://amirindah.lovestoblog.com',
    'http://amirindah.lovestoblog.com',
    'file://', // For local testing
    null // For direct access
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins) || empty($origin)) {
    if (!empty($origin)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        header("Access-Control-Allow-Origin: https://amirindah.lovestoblog.com");
    }
} else {
    header("Access-Control-Allow-Origin: https://amirindah.lovestoblog.com");
}

header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Database configuration - Direct configuration
$db_config = [
    'host' => 'sql312.infinityfree.com',
    'dbname' => 'if0_39826300_amir',
    'username' => 'if0_39826300',
    'password' => 'N40pNJxkMqvX7Aq',
    'charset' => 'utf8mb4'
];

// Database connection with error handling
try {
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed',
        'details' => $e->getMessage()
    ]);
    exit;
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Helper functions
function sanitizeInput($data) {
    return strip_tags(trim($data));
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

// Debug: Log request information
error_log("RSVP API Request - Action: " . $action . ", Method: " . $_SERVER['REQUEST_METHOD'] . ", IP: " . getClientIP());

// If no action specified, return available actions
if (empty($action)) {
    echo json_encode([
        'success' => true,
        'message' => 'Wedding RSVP API is running',
        'available_actions' => ['submit_rsvp', 'submit_wish', 'get_wishes', 'get_rsvp_stats', 'get_stats', 'get_rsvp_data', 'get_recent_activity']
    ]);
    exit;
}

// Main API handler
try {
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
        
        case 'get_rsvp_stats':
            getRSVPStats($pdo);
            break;
        
        case 'get_stats':
            getStats($pdo);
            break;
        
        case 'get_rsvp_data':
            getRSVPData($pdo);
            break;
        
        case 'get_recent_activity':
            getRecentActivity($pdo);
            break;
        
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid action',
                'action' => $action,
                'available_actions' => ['submit_rsvp', 'submit_wish', 'get_wishes', 'get_rsvp_stats', 'get_stats', 'get_rsvp_data', 'get_recent_activity']
            ]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error occurred',
        'details' => $e->getMessage()
    ]);
    error_log("RSVP API Error: " . $e->getMessage());
}

/**
 * Handle RSVP Submission (combined RSVP + Wish)
 */
function handleRSVPSubmission($pdo, $input) {
    try {
        // Validate input data
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid input data format'
            ]);
            return;
        }

        // Validate required fields
        if (empty($input['guest_name']) || empty($input['attendance'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Guest name and attendance are required'
            ]);
            return;
        }

        // Sanitize input data
        $guestName = sanitizeInput($input['guest_name']);
        $attendance = sanitizeInput($input['attendance']);
        $guestCount = (int)($input['guest_count'] ?? 1);
        $email = !empty($input['email']) ? sanitizeInput($input['email']) : null;
        $phone = !empty($input['phone']) ? sanitizeInput($input['phone']) : null;
        $wishMessage = !empty($input['wish_message']) ? sanitizeInput($input['wish_message']) : null;
        
        // Validate attendance value
        if (!in_array($attendance, ['hadir', 'tidak-hadir'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid attendance value. Must be "hadir" or "tidak-hadir"'
            ]);
            return;
        }

        // Validate guest count
        if ($guestCount < 1 || $guestCount > 10) {
            $guestCount = 1;
        }

        // Check for duplicate submission (same guest name in last 24 hours)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM rsvp_responses 
            WHERE guest_name = ? AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute([$guestName]);
        
        if ($stmt->fetchColumn() > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'error' => 'RSVP already submitted recently. Please wait 24 hours before resubmitting.'
            ]);
            return;
        }

        // Start transaction
        $pdo->beginTransaction();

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

        // If wish message is provided, save it as well
        if (!empty($wishMessage) && strlen($wishMessage) >= 5) {
            $stmt = $pdo->prepare("
                INSERT INTO guest_wishes (
                    guest_name, wish_message, ip_address, user_agent, is_approved, created_at
                ) VALUES (?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $guestName,
                $wishMessage,
                getClientIP(),
                getUserAgent()
            ]);
        }

        // Commit transaction
        $pdo->commit();

        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => !empty($wishMessage) ? 
                    'RSVP and wedding wish submitted successfully' : 
                    'RSVP submitted successfully',
                'data' => [
                    'guest_name' => $guestName,
                    'attendance' => $attendance,
                    'guest_count' => $guestCount,
                    'wish_submitted' => !empty($wishMessage) && strlen($wishMessage) >= 5,
                    'submitted_at' => date('Y-m-d H:i:s')
                ]
            ]);
        } else {
            throw new Exception('Failed to submit RSVP');
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to submit RSVP',
            'details' => $e->getMessage()
        ]);
        error_log("RSVP Submission Error: " . $e->getMessage());
    }
}

/**
 * Handle Wish Submission
 */
function handleWishSubmission($pdo, $input) {
    try {
        if (!$input || empty($input['wishName']) || empty($input['wishMessage'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Guest name and wish message are required'
            ]);
            return;
        }

        $guestName = sanitizeInput($input['wishName']);
        $wishMessage = sanitizeInput($input['wishMessage']);

        if (strlen($wishMessage) < 5) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Wish message must be at least 5 characters'
            ]);
            return;
        }

        $stmt = $pdo->prepare("
            INSERT INTO guest_wishes (
                guest_name, wish_message, ip_address, user_agent, is_approved, created_at
            ) VALUES (?, ?, ?, ?, 1, NOW())
        ");

        $result = $stmt->execute([
            $guestName,
            $wishMessage,
            getClientIP(),
            getUserAgent()
        ]);

        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Wedding wish submitted successfully',
                'data' => [
                    'guest_name' => $guestName,
                    'wish_message' => $wishMessage,
                    'submitted_at' => date('Y-m-d H:i:s')
                ]
            ]);
        } else {
            throw new Exception('Failed to submit wish');
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to submit wish',
            'details' => $e->getMessage()
        ]);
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
        echo json_encode([
            'success' => false,
            'error' => 'Failed to get wishes',
            'details' => $e->getMessage()
        ]);
        error_log("Get Wishes Error: " . $e->getMessage());
    }
}

/**
 * Get RSVP Statistics
 */
function getRSVPStats($pdo) {
    try {
        // Get attendance stats
        $stmt = $pdo->prepare("
            SELECT 
                attendance,
                COUNT(*) as count,
                SUM(guest_count) as total_guests
            FROM rsvp_responses 
            GROUP BY attendance
        ");
        $stmt->execute();
        $attendance_stats = $stmt->fetchAll();

        // Get total stats
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_responses,
                SUM(guest_count) as total_guests,
                COUNT(DISTINCT DATE(created_at)) as response_days
            FROM rsvp_responses
        ");
        $stmt->execute();
        $total_stats = $stmt->fetch();

        // Get recent wishes count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM guest_wishes WHERE is_approved = 1");
        $stmt->execute();
        $wishes_count = $stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'data' => [
                'attendance_stats' => $attendance_stats,
                'total_stats' => $total_stats,
                'wishes_count' => (int)$wishes_count,
                'generated_at' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to get RSVP statistics',
            'details' => $e->getMessage()
        ]);
        error_log("Get RSVP Stats Error: " . $e->getMessage());
    }
}

/**
 * Get Dashboard Statistics
 */
function getStats($pdo) {
    try {
        // Get RSVP stats
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_rsvp,
                COUNT(CASE WHEN attendance = 'hadir' THEN 1 END) as attending_count,
                COUNT(CASE WHEN attendance = 'tidak-hadir' THEN 1 END) as not_attending_count,
                SUM(CASE WHEN attendance = 'hadir' THEN guest_count ELSE 0 END) as total_attending_guests
            FROM rsvp_responses
        ");
        $stmt->execute();
        $rsvp_stats = $stmt->fetch();

        // Get wishes count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM guest_wishes WHERE is_approved = 1");
        $stmt->execute();
        $wishes_count = $stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'data' => [
                'total_rsvp' => (int)$rsvp_stats['total_rsvp'],
                'attending_count' => (int)$rsvp_stats['attending_count'],
                'not_attending_count' => (int)$rsvp_stats['not_attending_count'],
                'total_wishes' => (int)$wishes_count,
                'total_attending_guests' => (int)$rsvp_stats['total_attending_guests'],
                'generated_at' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to get statistics',
            'details' => $e->getMessage()
        ]);
        error_log("Get Stats Error: " . $e->getMessage());
    }
}

/**
 * Get RSVP Data for Admin
 */
function getRSVPData($pdo) {
    try {
        $limit = (int)($_GET['limit'] ?? 50);
        $offset = (int)($_GET['offset'] ?? 0);
        
        $stmt = $pdo->prepare("
            SELECT 
                guest_name, 
                attendance, 
                guest_count, 
                email, 
                phone, 
                created_at
            FROM rsvp_responses 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $rsvp_data = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $rsvp_data
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to get RSVP data',
            'details' => $e->getMessage()
        ]);
        error_log("Get RSVP Data Error: " . $e->getMessage());
    }
}

/**
 * Get Recent Activity
 */
function getRecentActivity($pdo) {
    try {
        $limit = (int)($_GET['limit'] ?? 10);
        
        // Get recent RSVP submissions with wishes
        $stmt = $pdo->prepare("
            SELECT 
                r.guest_name,
                r.attendance,
                r.guest_count,
                r.created_at,
                w.wish_message
            FROM rsvp_responses r
            LEFT JOIN guest_wishes w ON r.guest_name = w.guest_name AND w.is_approved = 1
            ORDER BY r.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $recent_activity = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'data' => $recent_activity
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Failed to get recent activity',
            'details' => $e->getMessage()
        ]);
        error_log("Get Recent Activity Error: " . $e->getMessage());
    }
}
?>
