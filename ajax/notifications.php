<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_notifications':
        getNotifications();
        break;

    case 'mark_as_read':
        markNotificationAsRead();
        break;

    case 'mark_all_read':
        markAllNotificationsAsRead();
        break;

    case 'get_count':
        getNotificationCount();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
        exit;
}

function getNotifications()
{
    $userId = $_SESSION['user_id'];
    $db = getDB();

    // Get notifications with article details
    $stmt = $db->prepare('
        SELECT an.*, 
               a.title, 
               a.slug,
               a.featured_image,
               u.username as author_username,
               u.full_name as author_name,
               c.name as category_name,
               DATE_FORMAT(a.created_at, "%d %b %Y %H:%i") as formatted_date
        FROM article_notifications an
        JOIN articles a ON an.article_id = a.id
        JOIN users u ON a.author_id = u.id
        LEFT JOIN categories c ON a.category_id = c.id
        WHERE an.user_id = ?
        ORDER BY an.created_at DESC
        LIMIT 10
    ');
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => getUnreadNotificationCount($userId)
    ]);
}

function markNotificationAsRead()
{
    $userId = $_SESSION['user_id'];
    $notificationId = $_POST['notification_id'] ?? 0;

    if (!$notificationId) {
        echo json_encode(['success' => false, 'message' => 'ID notifikasi tidak valid']);
        exit;
    }

    $db = getDB();
    $stmt = $db->prepare('
        UPDATE article_notifications 
        SET is_read = TRUE 
        WHERE id = ? AND user_id = ?
    ');

    $success = $stmt->execute([$notificationId, $userId]);

    echo json_encode([
        'success' => $success,
        'unread_count' => getUnreadNotificationCount($userId)
    ]);
}

function markAllNotificationsAsRead()
{
    $userId = $_SESSION['user_id'];
    $db = getDB();

    $stmt = $db->prepare('
        UPDATE article_notifications 
        SET is_read = TRUE 
        WHERE user_id = ? AND is_read = FALSE
    ');

    $success = $stmt->execute([$userId]);

    echo json_encode([
        'success' => $success,
        'unread_count' => 0
    ]);
}

function getNotificationCount()
{
    $userId = $_SESSION['user_id'];

    echo json_encode([
        'success' => true,
        'unread_count' => getUnreadNotificationCount($userId)
    ]);
}

header('Content-Type: application/json');
// Asumsi Anda sudah meng-include config.php dan punya fungsi getDB()
require_once 'config.php'; // Sesuaikan path ini jika perlu

// Pastikan pengguna sudah login
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'User not logged in.']);
    exit;
}

$db = getDB();
$user_id = getCurrentUser()['id']; // Asumsi Anda punya fungsi getCurrentUser()

try {
    // Ambil beberapa notifikasi terbaru
    $stmt = $db->prepare('
        SELECT id, message, link, is_read, created_at 
        FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 5
    ');
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hitung notifikasi belum dibaca
    $unreadStmt = $db->prepare('
        SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0
    ');
    $unreadStmt->execute([$user_id]);
    $unreadCount = $unreadStmt->fetchColumn();

    // Kirim data dalam format JSON
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unreadCount
    ]);

} catch (Exception $e) {
    error_log("Error fetching notifications: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch data.']);
}