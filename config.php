<?php

// config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Fauzandestro123');
define('DB_NAME', 'wakanda_blog');

// Site Configuration
define('SITE_NAME', 'LensaPena.id');
define('SITE_URL', 'http://localhost/Folder Baru/');
define('BASE_PATH', __DIR__ . '/');

// Security
define('SESSION_LIFETIME', 86400); // 24 hours

define('LOCKOUT_TIME', 900); // 15 minutes

// Application Settings
define('WORDS_PER_MINUTE', 200);
define('POSTS_PER_PAGE', 10);
define('EXCERPT_LENGTH', 150);
define('PREVIEW_LENGTH', 300);
define('PASSWORD_MIN_LENGTH', 8);
// Di config.php, tambahkan:
define('ALLOW_ADMIN_REGISTRATION', true); // Set false untuk disable
define('ADMIN_REGISTRATION_CODE', 'adminku'); // Ganti dengan code rahasia
// Untuk mengaktifkan login admin
define('ALLOW_ADMIN_LOGIN', true);

// Untuk mengaktifkan remember me (opsional)
define('ALLOW_REMEMBER_ME', true);

// Untuk maksimal percobaan login (opsional)
define('MAX_LOGIN_ATTEMPTS', 5);
define('GUEST_MAX_ARTICLES', 1); // Maksimal artikel yang bisa dibaca guest
define('GUEST_SESSION_DURATION',60); //86400);

// Start session
session_start();

// Database connection
function getDB()
{
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $db;
}

// CSRF token generation
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF token validation
function validateCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}


// Authentication Functions
function isLoggedIn()
{
    return isset($_SESSION['user_id'], $_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function hasRole($role)
{
    if (!isLoggedIn()) return false;
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function getCurrentUserRole()
{
    if (!isLoggedIn()) return 'guest';
    return $_SESSION['role'] ?? 'guest';
}

function getCurrentUser()
{
    static $user = null;

    if (!isLoggedIn()) {
        return null;
    }

    if ($user === null) {
        try {
            $db = getDB();
            $stmt = $db->prepare('SELECT id, username, email, full_name, avatar, role FROM users WHERE id = ? AND is_active = 1');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            error_log('Get current user error: ' . $e->getMessage());
            return null;
        }
    }

    return $user;
}

function isAdmin()
{
    return hasRole('admin') || hasRole('super_admin');
}

// Authorization Functions
function canAccessContent($minRole)
{
    $userRole = getCurrentUserRole();

    // Define role hierarchy
    $roleHierarchy = [
        'guest' => 0,
        'user' => 1,
        'admin' => 2,
        'super_admin' => 3
    ];

    $userLevel = $roleHierarchy[$userRole] ?? 0;
    $requiredLevel = $roleHierarchy[$minRole] ?? 0;

    return $userLevel >= $requiredLevel;
}

function requireRole($requiredRole)
{
    if (!canAccessContent($requiredRole)) {
        if (!isLoggedIn()) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            header('Location: login_user.php');
        } else {
            header('HTTP/1.1 403 Forbidden');
            die('Access denied. You need ' . $requiredRole . ' privileges.');
        }
        exit;
    }
}

function requireLogin()
{
    requireRole('user');
}

function requireAdmin()
{
    requireRole('admin');
}

// Content Preview Function
function getContentPreview($content, $length = PREVIEW_LENGTH, $fullContent = false, $minRole = 'guest')
{
    if ($fullContent && canAccessContent($minRole)) {
        return $content;
    }

    $stripped = strip_tags($content);
    $preview = substr($stripped, 0, $length);

    if (strlen($stripped) > $length) {
        $preview .= '...';

        if (!canAccessContent($minRole)) {
            $preview .= '<div class="login-prompt mt-3 p-3 bg-light border rounded">
                <p class="mb-0">
                    <i class="fas fa-lock me-2"></i>
                    To read the full article, please 
                    <a href="login_user.php?redirect=' . urlencode($_SERVER['REQUEST_URI']) . '">login</a>
                </p>
            </div>';
        }
    }

    return nl2br(htmlspecialchars($preview));
}

// Utility Functions
function calculateReadingTime($content)
{
    $wordCount = str_word_count(strip_tags($content));
    return max(1, ceil($wordCount / WORDS_PER_MINUTE));
}

function formatDate($date)
{
    return date('F j, Y', strtotime($date));
}


// Password Validation
function validatePasswordStrength($password)
{
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter';
    }

    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter';
    }

    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number';
    }

    return true;
}

// Activity Logging
function logActivity($action, $details = '')
{
    if (!isLoggedIn()) return false;

    try {
        $db = getDB();
        $stmt = $db->prepare('
            INSERT INTO activity_logs 
            (user_id, action, details, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ');

        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);

        return true;
    } catch (Exception $e) {
        error_log('Activity log error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Log admin activity
 * 
 * @param string $action Action name
 * @param string $description Description of the action
 * @param int|null $user_id User ID (defaults to current user)
 * @return bool Success status
 */
function logAdminActivity($action, $description = '', $user_id = null)
{
    global $db;

    if (!$db) {
        $db = getDB();
    }

    if ($user_id === null) {
        // Get current user ID from session
        $user_id = $_SESSION['user_id'] ?? 0;
    }

    try {
        $stmt = $db->prepare("
            INSERT INTO admin_logs 
            (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");

        return $stmt->execute([
            $user_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        // Log error but don't break the main functionality
        error_log("Failed to log admin activity: " . $e->getMessage());
        return false;
    }
}
function trackGuestActivity($type, $article_id = null, $check_only = false)
{
    if (isLoggedIn()) return ['can_access' => true, 'count' => 0, 'articles_read_today' => 0];

    $session_id = session_id();
    $ip = $_SERVER['REMOTE_ADDR'];
    $db = getDB();

    if (!$check_only) {
        $stmt = $db->prepare("
            INSERT INTO guest_limits (session_id, ip_address, last_reset, {$type}_today) 
            VALUES (?, ?, CURDATE(), 1) 
            ON DUPLICATE KEY UPDATE {$type}_today = {$type}_today + 1, last_reset = CURDATE()
        ");
        $stmt->execute([$session_id, $ip]);
    }

    $stmt = $db->prepare("SELECT * FROM guest_limits WHERE session_id = ? AND ip_address = ? AND last_reset = CURDATE()");
    $stmt->execute([$session_id, $ip]);
    $limits = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['articles_read_today' => 0];

    $guest_article_limit = 3;
    return [
        'can_access' => $limits[$type . '_today'] < $guest_article_limit,
        'count' => $limits[$type . '_today'] ?? 0,
        'limit' => $guest_article_limit,
        'articles_read_today' => $limits['articles_read_today'] ?? 0
    ];
}
function pageTitle($title)
{
    echo "<title>" . htmlspecialchars($title) . "</title>";
}

// Fungsi untuk memeriksa limit guest
function checkGuestArticleLimit()
{
    if (isLoggedIn()) {
        return true; // User logged in tidak ada limit
    }

    // Mulai session hanya jika belum aktif
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $sessionId = session_id();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // Hitung artikel yang sudah dibaca dalam 24 jam terakhir
    $db = getDB();

    // Gunakan ? untuk durasi, dan ubah unitnya jadi SECOND (Detik)
    $stmt = $db->prepare('
        SELECT COUNT(DISTINCT article_id) as view_count 
        FROM guest_article_views 
        WHERE (session_id = ? OR ip_address = ?) 
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ');

    // Masukkan GUEST_SESSION_DURATION ke dalam parameter execute (urutan ke-3)
    $stmt->execute([$sessionId, $ipAddress, GUEST_SESSION_DURATION]);

    $result = $stmt->fetch();
    return $result['view_count'] < GUEST_MAX_ARTICLES;


    // $db = getDB();
    // $stmt = $db->prepare('
    //     SELECT COUNT(DISTINCT article_id) as view_count 
    //     FROM guest_article_views 
    //     WHERE (session_id = ? OR ip_address = ?) 
    //     AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
    // ');
    // $stmt->execute([$sessionId, $ipAddress]);
    // $result = $stmt->fetch();
}
// Fungsi untuk mencatat view artikel oleh guest
function recordGuestArticleView($articleId)
{
    if (isLoggedIn()) {
        return; // Tidak perlu catat untuk user login
    }

    // Periksa dulu apakah sesi belum aktif, baru jalankan start
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $db = getDB();
    $stmt = $db->prepare('
        INSERT INTO guest_article_views 
        (session_id, ip_address, article_id, user_agent) 
        VALUES (?, ?, ?, ?)
    ');

    $stmt->execute([
        session_id(),
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        $articleId,
        $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]);
}

// Fungsi untuk mendapatkan notifikasi unread
function getUnreadNotifications($userId = null)
{
    if (!$userId && isLoggedIn()) {
        $userId = $_SESSION['user_id'];
    }

    if (!$userId) return [];

    $db = getDB();
    $stmt = $db->prepare('
        SELECT an.*, a.title, a.slug, a.created_at as article_date 
        FROM article_notifications an
        JOIN articles a ON an.article_id = a.id
        WHERE an.user_id = ? AND an.is_read = FALSE
        ORDER BY an.created_at DESC
        LIMIT 10
    ');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// Fungsi untuk mendapatkan jumlah notifikasi unread
function getUnreadNotificationCount($userId = null)
{
    if (!$userId && isLoggedIn()) $userId = $_SESSION['user_id'];
    if (!$userId) return 0;

    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}




// Fungsi untuk mengirim notifikasi artikel baru ke subscribers
function sendNewArticleNotification($articleId)
{
    $db = getDB();

    // Get all active subscribers
    $stmt = $db->prepare('
        SELECT user_id FROM article_subscriptions 
        WHERE is_active = TRUE
    ');
    $stmt->execute();
    $subscribers = $stmt->fetchAll();

    // Insert notifications for each subscriber
    foreach ($subscribers as $subscriber) {
        $stmt = $db->prepare('
            INSERT INTO article_notifications (article_id, user_id)
            VALUES (?, ?)
        ');
        $stmt->execute([$articleId, $subscriber['user_id']]);
    }
}

// Fungsi untuk subscribe/unsubscribe artikel baru
function toggleArticleSubscription($userId, $subscribe = true)
{
    $db = getDB();

    if ($subscribe) {
        $stmt = $db->prepare('
            INSERT INTO article_subscriptions (user_id) 
            VALUES (?)
            ON DUPLICATE KEY UPDATE is_active = TRUE
        ');
    } else {
        $stmt = $db->prepare('
            UPDATE article_subscriptions 
            SET is_active = FALSE 
            WHERE user_id = ?
        ');
    }

    return $stmt->execute([$userId]);
}

// Helper untuk cek follow
function isUserFollowing($userId, $articleId)
{
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM article_follows WHERE user_id = ? AND article_id = ?');
    $stmt->execute([$userId, $articleId]);
    return $stmt->fetch() !== false;
}


function getNotifications()
{
    $userId = $_SESSION['user_id'];
    $db = getDB();
    $stmt = $db->prepare('
        SELECT n.*, a.title as article_title 
        FROM notifications n 
        LEFT JOIN articles a ON n.article_id = a.id
        WHERE n.user_id = ? 
        ORDER BY n.created_at DESC LIMIT 10
    ');
    $stmt->execute([$userId]);
    echo json_encode([
        'success' => true,
        'notifications' => $stmt->fetchAll(),
        'unread_count' => getUnreadNotificationCount($userId)
    ]);
}

function markNotificationAsRead()
{
    $userId = $_SESSION['user_id'];
    $notificationId = $_POST['notification_id'] ?? 0;
    $db = getDB();
    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $success = $stmt->execute([$notificationId, $userId]);
    echo json_encode([
        'success' => $success,
        'unread_count' => getUnreadNotificationCount($userId)
    ]);
}
// NOTIF FUNCTIONS (config.php - tambah di AKHIR)
function testSendNotification()
{
    $userId = $_SESSION['user_id'] ?? 1;
    $result = sendNotification($userId, 'TEST', 'Test OK', 'test', 'articles.php');
    echo json_encode([
        'success' => $result,
        'user_id' => $userId,
        'message' => $result ? 'Test berhasil!' : 'Gagal!'
    ]);
}


function sendNotificationToAllUsers($db, $title, $message, $type = 'info', $related_id = null)
{
    try {
        // Get all active users except the sender (admin)
        $users = $db->query('SELECT id FROM users WHERE id != ' . $_SESSION['user_id'] . ' AND is_active = 1')->fetchAll();

        foreach ($users as $user) {
            sendNotification($db, $user['id'], $title, $message, $type, $related_id);
        }
        return true;
    } catch (Exception $e) {
        error_log('Bulk notification error: ' . $e->getMessage());
        return false;
    }
}

function sendNotificationToSubscribers($db, $title, $message, $type = 'new_article', $article_id = null)
{
    try {
        // Get users who subscribed to notifications
        $users = $db->query('
            SELECT DISTINCT u.id 
            FROM users u 
            LEFT JOIN user_settings us ON u.id = us.user_id 
            WHERE u.is_active = 1 
            AND (us.notify_new_articles IS NULL OR us.notify_new_articles = 1)
        ')->fetchAll();

        foreach ($users as $user) {
            sendNotification($db, $user['id'], $title, $message, $type, $article_id);
        }
        return true;
    } catch (Exception $e) {
        error_log('Subscriber notification error: ' . $e->getMessage());
        return false;
    }
}
// config.php atau functions.php - VERSI FIXED
function timeAgo($date)
{
    $timestamp = strtotime($date);
    $currentTime = time();
    $timeDifference = $currentTime - $timestamp;

    $seconds = $timeDifference;
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2592000);
    $years = round($seconds / 31536000);

    if ($seconds < 60) {
        return "just now";
    } elseif ($minutes < 60) {
        return $minutes == 1 ? "1 minute ago" : $minutes . " minutes ago";
    } elseif ($hours < 24) {
        return $hours == 1 ? "1 hour ago" : $hours . " hours ago";
    } elseif ($days < 7) {
        return $days == 1 ? "yesterday" : $days . " days ago";
    } elseif ($weeks < 4) {
        return $weeks == 1 ? "1 week ago" : $weeks . " weeks ago";
    } elseif ($months < 12) {
        return $months == 1 ? "1 month ago" : $months . " months ago";
    } else {
        return $years == 1 ? "1 year ago" : $years . " years ago";
    }
}
// ... biarkan kode koneksi database utama di atas ...
// ... kode koneksi database utama di atas ...

// --- LOGIKA MAINTENANCE MODE (FIX LOGIN ADMIN) ---

// 1. Dapatkan Nama File yang Sedang Diakses
$current_script = basename($_SERVER['SCRIPT_NAME']);

// 2. DAFTAR FILE "KEBAL" (Whitelist)
// Tambahkan 'login_admin.php' ke sini agar tidak kena blokir
if (
    $current_script == 'maintenance.php' ||
    $current_script == 'login.php' ||
    $current_script == 'login_admin.php'
) {
    return; // Berhenti mengecek, biarkan file ini terbuka
}

// 3. Cek Status Login Admin
$is_admin = false;
if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'super_admin')) {
    $is_admin = true;
}

// 4. Cek Database (Koneksi Khusus)
$is_maintenance = false;
// Sesuaikan password database Anda di sini
$m_conn = mysqli_connect("localhost", "root", "Fauzandestro123", "wakanda_blog");

if ($m_conn) {
    $m_query = mysqli_query($m_conn, "SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");
    if ($m_query && mysqli_num_rows($m_query) > 0) {
        $data = mysqli_fetch_assoc($m_query);
        if ($data['setting_value'] === 'true') {
            $is_maintenance = true;
        }
    }
    mysqli_close($m_conn);
}

// 5. EKSEKUSI BLOKIR
// Cek apakah user sedang mengakses folder admin?
$in_admin_folder = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;

// Jika Maintenance AKTIF && User BUKAN Admin && BUKAN di folder admin
if ($is_maintenance && !$is_admin && !$in_admin_folder) {

    // Deteksi Path Otomatis
    $base_path = dirname($_SERVER['SCRIPT_NAME']);

    // Redirect ke maintenance.php
    header("Location: " . $base_path . "/maintenance.php");
    exit();
}

// FUNGSI MENCATAT AKTIVITAS
if (!function_exists('logActivity')) {
    function logActivity($user_id, $action, $details = '')
    {
        try {
            $db = getDB(); // Pastikan koneksi database menggunakan fungsi getDB()
            $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$user_id, $action, $details]);
        } catch (Exception $e) {
            // Biarkan kosong agar error log tidak mengganggu user experience
        }
    }
}

/**
 * Fungsi untuk mengirim notifikasi
 */
function sendNotification($db, $user_id, $title, $message, $type = 'info', $related_id = null, $related_type = null)
{
    try {
        $stmt = $db->prepare("
            INSERT INTO notifications 
            (user_id, title, message, type, related_id, related_type, is_read, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
        ");
        return $stmt->execute([$user_id, $title, $message, $type, $related_id, $related_type]);
    } catch (Exception $e) {
        error_log("Error sending notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk mengirim notifikasi ke semua user (kecuali excluded)
 */
function broadcastNotification($db, $title, $message, $type = 'info', $exclude_user_id = null, $related_id = null, $related_type = null)
{
    try {
        $sql = "SELECT id FROM users WHERE is_active = 1";
        $params = [];

        if ($exclude_user_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_user_id;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll();

        foreach ($users as $user) {
            sendNotification($db, $user['id'], $title, $message, $type, $related_id, $related_type);
        }

        return true;
    } catch (Exception $e) {
        error_log("Error broadcasting notification: " . $e->getMessage());
        return false;
    }
}

function generateSlug($string)
{
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

/**
 * Sanitize input
 */
function sanitize($data)
{
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

?>