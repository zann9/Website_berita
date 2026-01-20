<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!validateCSRFToken($csrf_token)) {
    $_SESSION['error'] = 'Invalid CSRF token';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

$article_id = (int)($_POST['article_id'] ?? 0);
$content = sanitize($_POST['content'] ?? '');

if (!$article_id || empty($content)) {
    $_SESSION['error'] = 'Invalid data';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

$db = getDB();

// Check if article exists and is published
$stmt = $db->prepare('SELECT id, title, author_id FROM articles WHERE id = ? AND is_published = TRUE');
$stmt->execute([$article_id]);
$article = $stmt->fetch();
if (!$article) {
    $_SESSION['error'] = 'Article not found';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

// Insert comment
$stmt = $db->prepare('INSERT INTO comments (article_id, user_id, content, is_approved) VALUES (?, ?, ?, TRUE)');
if ($stmt->execute([$article_id, $_SESSION['user_id'], $content])) {
    $comment_id = $db->lastInsertId();

    // ===============================
    // TAMBAHKAN NOTIFIKASI DI SINI
    // ===============================
    try {
        // 1. Notifikasi untuk penulis artikel (kecuali jika penulis mengomentari artikelnya sendiri)
        if ($article['author_id'] != $_SESSION['user_id']) {
            $stmt = $db->prepare("
                INSERT INTO notifications 
                (user_id, title, message, type, related_id, related_type, is_read, created_at) 
                VALUES (?, ?, ?, 'comment', ?, 'comment', 0, NOW())
            ");

            $message = "User " . $_SESSION['username'] . " mengomentari artikel Anda: \"" .
                (strlen($content) > 50 ? substr($content, 0, 50) . "..." : $content) . "\"";

            $stmt->execute([
                $article['author_id'],
                "Komentar Baru di Artikel Anda",
                $message,
                $comment_id
            ]);
        }

        // 2. Notifikasi untuk admin (opsional)
        $stmt = $db->prepare("SELECT id FROM users WHERE role IN ('admin', 'super_admin') AND id != ?");
        $stmt->execute([$_SESSION['user_id']]);
        $admins = $stmt->fetchAll();

        foreach ($admins as $admin) {
            $stmt = $db->prepare("
                INSERT INTO notifications 
                (user_id, title, message, type, related_id, related_type, is_read, created_at) 
                VALUES (?, ?, ?, 'comment', ?, 'comment', 0, NOW())
            ");
            $stmt->execute([
                $admin['id'],
                "Komentar Baru Perlu Moderasi",
                "Ada komentar baru yang perlu diperiksa",
                $comment_id
            ]);
        }

        $_SESSION['success'] = 'Komentar berhasil diposting!';
    } catch (Exception $e) {
        // Tetap sukses posting komentar, hanya notifikasi yang gagal
        error_log("Gagal membuat notifikasi: " . $e->getMessage());
        $_SESSION['success'] = 'Komentar berhasil diposting!';
    }
} else {
    $_SESSION['error'] = 'Failed to post comment';
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit;
