<?php
header('Content-Type: application/json');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_exit(405, 'Method not allowed');
}

if (!isLoggedIn()) {
    http_response_exit(401, 'Authentication required');
}

$input = json_decode(file_get_contents('php://input'), true);
$postId = (int)($input['post_id'] ?? 0);
$duration = (int)($input['duration'] ?? 0);

if (!$postId || !$duration) {
    http_response_exit(400, 'Invalid data');
}

$db = getDB();

// Verify post exists and is published
$stmt = $db->prepare('SELECT id FROM posts WHERE id = ? AND published = 1');
$stmt->execute([$postId]);
if (!$stmt->fetch()) {
    http_response_exit(404, 'Post not found');
}

// Check if user already has a reading record for this post
$stmt = $db->prepare('SELECT id, duration FROM reading_progress WHERE user_id = ? AND post_id = ?');
$stmt->execute([$_SESSION['user_id'], $postId]);
$existing = $stmt->fetch();

if ($existing) {
    // Update existing record if new duration is longer
    if ($duration > $existing['duration']) {
        $stmt = $db->prepare('UPDATE reading_progress SET duration = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$duration, $existing['id']]);
    }
} else {
    // Insert new record
    $stmt = $db->prepare('INSERT INTO reading_progress (user_id, post_id, duration, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
    $stmt->execute([$_SESSION['user_id'], $postId, $duration]);
}

echo json_encode(['success' => true]);

function http_response_exit($code, $message) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}
?>
