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

$article_id = (int)($_POST['article_id'] ?? 0);
$content = sanitize($_POST['content'] ?? '');

if (!$article_id || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$db = getDB();

// Check if article exists and is published
$stmt = $db->prepare('SELECT id FROM articles WHERE id = ? AND is_published = TRUE');
$stmt->execute([$article_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Article not found']);
    exit;
}

// Insert comment
$stmt = $db->prepare('INSERT INTO comments (article_id, user_id, content, is_approved) VALUES (?, ?, ?, FALSE)');
if ($stmt->execute([$article_id, $_SESSION['user_id'], $content])) {
    echo json_encode(['success' => true, 'message' => 'Comment posted successfully and awaiting approval']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to post comment']);
}
?>
