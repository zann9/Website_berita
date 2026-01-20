<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!validateCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$post_id = (int)($_POST['post_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$post_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
    exit;
}

$db = getDB();

if ($action === 'add') {
    $stmt = $db->prepare('INSERT IGNORE INTO favorites (user_id, post_id) VALUES (?, ?)');
    $stmt->execute([$_SESSION['user_id'], $post_id]);
    echo json_encode(['success' => true, 'message' => 'Added to favorites']);
} elseif ($action === 'remove') {
    $stmt = $db->prepare('DELETE FROM favorites WHERE user_id = ? AND post_id = ?');
    $stmt->execute([$_SESSION['user_id'], $post_id]);
    echo json_encode(['success' => true, 'message' => 'Removed from favorites']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
