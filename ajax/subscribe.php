<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

$action = $_POST['action'] ?? '';
$userId = $_SESSION['user_id'];

switch ($action) {
    case 'subscribe':
        $success = toggleArticleSubscription($userId, true);
        echo json_encode([
            'success' => $success,
            'message' => 'Berhasil berlangganan artikel baru',
            'subscribed' => true
        ]);
        break;

    case 'unsubscribe':
        $success = toggleArticleSubscription($userId, false);
        echo json_encode([
            'success' => $success,
            'message' => 'Berhenti berlangganan artikel baru',
            'subscribed' => false
        ]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
        exit;
}
