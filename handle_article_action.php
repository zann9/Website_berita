<?php
// FILE: handle_article_action.php
require_once 'config.php';

// Pastikan respon dalam format JSON
header('Content-Type: application/json');

// Mulai session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

// 2. Ambil & Validasi Data
$user_id = $_SESSION['user_id'];
$article_id = $_POST['article_id'] ?? 0;
$action = $_POST['action'] ?? '';

if (!$article_id || !$action) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}

$db = getDB();

try {
    // --- FITUR LIKE ---
    if ($action === 'like') {
        // Cek apakah user sudah like?
        $check = $db->prepare("SELECT id FROM likes WHERE user_id = ? AND article_id = ?");
        $check->execute([$user_id, $article_id]);

        if ($check->rowCount() > 0) {
            // Sudah like -> UNLIKE (Hapus)
            $db->prepare("DELETE FROM likes WHERE user_id = ? AND article_id = ?")->execute([$user_id, $article_id]);
            $status = 'unliked';
        } else {
            // Belum like -> LIKE (Simpan)
            $db->prepare("INSERT INTO likes (user_id, article_id) VALUES (?, ?)")->execute([$user_id, $article_id]);
            $status = 'liked';
        }

        // Hitung jumlah terbaru
        $count = $db->prepare("SELECT COUNT(*) FROM likes WHERE article_id = ?");
        $count->execute([$article_id]);
        $newCount = $count->fetchColumn();

        echo json_encode(['success' => true, 'status' => $status, 'new_count' => $newCount]);
    }

    // --- FITUR SIMPAN (FAVORITE) ---
    elseif ($action === 'favorite') {
        $check = $db->prepare("SELECT article_id FROM favorites WHERE user_id = ? AND article_id = ?");
        $check->execute([$user_id, $article_id]);

        if ($check->rowCount() > 0) {
            $db->prepare("DELETE FROM favorites WHERE user_id = ? AND article_id = ?")->execute([$user_id, $article_id]);
            $status = 'removed';
        } else {
            $db->prepare("INSERT INTO favorites (user_id, article_id) VALUES (?, ?)")->execute([$user_id, $article_id]);
            $status = 'saved';
        }

        echo json_encode(['success' => true, 'status' => $status]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
