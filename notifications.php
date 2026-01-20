<?php
// =========================================================
// FILE: notifications.php - MENGGUNAKAN TABEL notifications
// =========================================================

ob_start();
require_once 'partials/header.php';

// Koneksi database
$dbHost = 'localhost';
$dbName = 'wakanda_blog';
$dbUser = 'root';
$dbPass = 'Fauzandestro123';

try {
    $db = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode(['status' => 'error', 'message' => 'Database Error']);
        exit;
    }
    die("Koneksi Database Gagal");
}

// Cek login
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        ob_clean();
        echo json_encode(['status' => 'error', 'message' => 'Session expired']);
        exit;
    }
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// =========================================================
// API HANDLER
// =========================================================
if (isset($_GET['ajax'])) {
    ob_clean();
    header('Content-Type: application/json');

    try {
        switch ($_GET['ajax']) {
            // A. AMBIL DATA NOTIFIKASI DARI TABEL notifications
            case 'fetch':
                $stmt = $db->prepare("
                    SELECT 
                        id,
                        title,
                        message,
                        type,
                        related_id,
                        related_type,
                        is_read,
                        DATE_FORMAT(created_at, '%d %b %Y %H:%i') as formatted_date,
                        created_at,
                        TIMESTAMPDIFF(MINUTE, created_at, NOW()) as minutes_ago
                    FROM notifications 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 50
                ");
                $stmt->execute([$userId]);
                $notifications = $stmt->fetchAll();

                // Format waktu
                foreach ($notifications as &$notif) {
                    if ($notif['minutes_ago'] < 1) {
                        $notif['time_ago'] = 'Baru saja';
                    } elseif ($notif['minutes_ago'] < 60) {
                        $notif['time_ago'] = $notif['minutes_ago'] . ' menit lalu';
                    } elseif ($notif['minutes_ago'] < 1440) {
                        $hours = floor($notif['minutes_ago'] / 60);
                        $notif['time_ago'] = $hours . ' jam lalu';
                    } else {
                        $days = floor($notif['minutes_ago'] / 1440);
                        $notif['time_ago'] = $days . ' hari lalu';
                    }
                }

                // Hitung yang belum dibaca
                $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $stmt->execute([$userId]);
                $unread = $stmt->fetchColumn();

                echo json_encode([
                    'status' => 'success',
                    'data' => $notifications,
                    'unread' => $unread
                ]);
                break;

            // B. TANDAI SUDAH DIBACA
            case 'read':
                if (isset($_POST['id'])) {
                    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                    $stmt->execute([$_POST['id'], $userId]);
                    echo json_encode(['status' => 'success']);
                }
                break;

            // C. TANDAI SEMUA DIBACA
            case 'read_all':
                $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
                $stmt->execute([$userId]);
                echo json_encode(['status' => 'success']);
                break;

            // D. HAPUS NOTIFIKASI
            case 'delete':
                if (isset($_POST['id'])) {
                    $stmt = $db->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
                    $stmt->execute([$_POST['id'], $userId]);
                    echo json_encode(['status' => 'success']);
                }
                break;

            // E. TEST: BUAT NOTIFIKASI BARU
            case 'test':
                $title = "Test Notifikasi";
                $message = "Ini adalah notifikasi test yang dibuat pada " . date('H:i:s');

                $stmt = $db->prepare("
                    INSERT INTO notifications 
                    (user_id, title, message, type, created_at, is_read) 
                    VALUES (?, ?, ?, 'system', NOW(), 0)
                ");
                $stmt->execute([$userId, $title, $message]);

                echo json_encode(['status' => 'success']);
                break;

            default:
                echo json_encode(['status' => 'error', 'message' => 'Action tidak valid']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="id" class="notifications-page">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi • Wakanda Blog</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           CSS VARIABLES & THEME SYSTEM
           ============================================ */
        :root {
            /* Core Colors */
            --primary-50: #fef2f2;
            --primary-100: #fee2e2;
            --primary-500: #ef4444;
            --primary-600: #dc2626;
            --primary-700: #b91c1c;

            /* Neutral Colors */
            --neutral-50: #fafafa;
            --neutral-100: #f5f5f5;
            --neutral-200: #e5e5e5;
            --neutral-300: #d4d4d4;
            --neutral-400: #a3a3a3;
            --neutral-500: #737373;
            --neutral-600: #525252;
            --neutral-700: #404040;
            --neutral-800: #262626;
            --neutral-900: #171717;

            /* Semantic Colors */
            --success: #10b981;
            --warning: #f59e0b;
            --info: #3b82f6;
            --error: #ef4444;

            /* Background & Surface */
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-card: #ffffff;
            --bg-overlay: rgba(0, 0, 0, 0.5);

            /* Text Colors */
            --text-primary: var(--neutral-900);
            --text-secondary: var(--neutral-600);
            --text-muted: var(--neutral-500);
            --text-on-primary: #ffffff;

            /* Border & Divider */
            --border-color: var(--neutral-200);
            --border-radius-sm: 6px;
            --border-radius-md: 10px;
            --border-radius-lg: 16px;
            --border-radius-xl: 24px;

            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --shadow-inner: inset 0 2px 4px 0 rgba(0, 0, 0, 0.06);

            /* Spacing */
            --space-xs: 4px;
            --space-sm: 8px;
            --space-md: 16px;
            --space-lg: 24px;
            --space-xl: 32px;
            --space-2xl: 48px;

            /* Typography */
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            --font-size-xs: 0.75rem;
            /* 12px */
            --font-size-sm: 0.875rem;
            /* 14px */
            --font-size-base: 1rem;
            /* 16px */
            --font-size-lg: 1.125rem;
            /* 18px */
            --font-size-xl: 1.25rem;
            /* 20px */
            --font-size-2xl: 1.5rem;
            /* 24px */
            --font-size-3xl: 1.875rem;
            /* 30px */

            /* Transitions */
            --transition-fast: 150ms ease;
            --transition-base: 250ms ease;
            --transition-slow: 350ms ease;

            /* Z-index */
            --z-dropdown: 1000;
            --z-sticky: 1020;
            --z-modal: 1050;
            --z-popover: 1070;
            --z-toast: 1080;
        }

        /* Dark Theme */
        [data-theme="dark"] {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: #1e293b;
            --bg-overlay: rgba(0, 0, 0, 0.7);

            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;

            --border-color: #334155;

            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.3);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.3), 0 2px 4px -1px rgba(0, 0, 0, 0.2);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.3), 0 4px 6px -2px rgba(0, 0, 0, 0.2);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
        }

        /* ============================================
           BASE STYLES & RESET
           ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font-family);
            font-size: var(--font-size-base);
            line-height: 1.5;
            color: var(--text-primary);
            background-color: var(--bg-secondary);
            min-height: 100vh;
            transition: background-color var(--transition-base), color var(--transition-base);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a {
            color: inherit;
            text-decoration: none;
            transition: color var(--transition-fast);
        }

        button {
            font-family: inherit;
            cursor: pointer;
            border: none;
            background: none;
            transition: all var(--transition-fast);
        }

        ul,
        ol {
            list-style: none;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* ============================================
           LAYOUT CONTAINER
           ============================================ */
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: var(--space-lg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            gap: var(--space-xl);
        }

        @media (max-width: 768px) {
            .page-container {
                padding: var(--space-md);
                gap: var(--space-lg);
            }
        }

        /* ============================================
           HEADER SECTION
           ============================================ */
        .page-header {
            background: var(--bg-card);
            border-radius: var(--border-radius-lg);
            padding: var(--space-xl);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            animation: slideDown 0.5s ease;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: var(--space-lg);
        }

        @media (max-width: 640px) {
            .header-content {
                flex-direction: column;
                gap: var(--space-md);
            }
        }

        .header-info {
            flex: 1;
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: var(--space-md);
            margin-bottom: var(--space-sm);
        }

        .header-title h1 {
            font-size: var(--font-size-2xl);
            font-weight: 700;
            color: var(--text-primary);
        }

        .notification-count {
            background: var(--primary-500);
            color: var(--text-on-primary);
            font-size: var(--font-size-sm);
            font-weight: 600;
            padding: var(--space-xs) var(--space-md);
            border-radius: 50px;
            animation: pulse 2s infinite;
        }

        .header-subtitle {
            color: var(--text-muted);
            font-size: var(--font-size-base);
            margin-bottom: var(--space-lg);
        }

        .header-actions {
            display: flex;
            gap: var(--space-sm);
            flex-wrap: wrap;
        }

        /* ============================================
           BUTTON STYLES
           ============================================ */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-sm);
            padding: 10px 20px;
            border-radius: var(--border-radius-md);
            font-size: var(--font-size-sm);
            font-weight: 600;
            line-height: 1;
            transition: all var(--transition-base);
            user-select: none;
            border: 1px solid transparent;
        }

        .btn i {
            font-size: 1.1em;
        }

        .btn-primary {
            background: var(--primary-500);
            color: var(--text-on-primary);
            box-shadow: 0 2px 4px rgba(239, 68, 68, 0.2);
        }

        .btn-primary:hover {
            background: var(--primary-600);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(239, 68, 68, 0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 1px 2px rgba(239, 68, 68, 0.2);
        }

        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--neutral-100);
            border-color: var(--neutral-300);
        }

        [data-theme="dark"] .btn-secondary:hover {
            background: var(--neutral-800);
            border-color: var(--neutral-600);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #0da271;
            transform: translateY(-1px);
        }

        .btn-icon {
            width: 40px;
            height: 40px;
            padding: 0;
            border-radius: 50%;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .btn-icon:hover {
            background: var(--neutral-100);
            color: var(--text-primary);
            transform: translateY(-1px);
        }

        /* ============================================
           MAIN CONTENT AREA
           ============================================ */
        .main-content {
            background: var(--bg-card);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            overflow: hidden;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .content-header {
            padding: var(--space-lg) var(--space-xl);
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-secondary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: var(--space-md);
        }

        .filter-actions {
            display: flex;
            gap: var(--space-sm);
            align-items: center;
        }

        .filter-select {
            padding: 8px 16px;
            border-radius: var(--border-radius-md);
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-primary);
            font-size: var(--font-size-sm);
            cursor: pointer;
            transition: border-color var(--transition-fast);
        }

        .filter-select:hover {
            border-color: var(--neutral-400);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary-500);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        /* ============================================
           NOTIFICATIONS LIST
           ============================================ */
        .notifications-container {
            flex: 1;
            overflow-y: auto;
            max-height: 600px;
            position: relative;
        }

        .notifications-list {
            padding: var(--space-md);
        }

        .notification-item {
            padding: var(--space-lg);
            margin-bottom: var(--space-sm);
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-md);
            transition: all var(--transition-base);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.3s ease;
        }

        .notification-item:hover {
            transform: translateX(4px);
            border-color: var(--primary-200);
            box-shadow: var(--shadow-md);
        }

        .notification-item.unread {
            background: linear-gradient(135deg, var(--primary-50) 0%, var(--bg-card) 100%);
            border-left: 4px solid var(--primary-500);
        }

        [data-theme="dark"] .notification-item.unread {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, var(--bg-card) 100%);
        }

        .notification-content {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: var(--space-md);
            align-items: flex-start;
        }

        @media (max-width: 640px) {
            .notification-content {
                grid-template-columns: 1fr;
                gap: var(--space-sm);
            }
        }

        .notification-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--border-radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-lg);
            flex-shrink: 0;
        }

        .notification-icon.system {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .notification-icon.article {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .notification-icon.like {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
        }

        .notification-icon.comment {
            background: rgba(168, 85, 247, 0.1);
            color: #a855f7;
        }

        .notification-details {
            flex: 1;
        }

        .notification-title {
            font-size: var(--font-size-base);
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: var(--space-sm);
        }

        .notification-message {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: var(--space-sm);
        }

        .notification-meta {
            display: flex;
            gap: var(--space-lg);
            font-size: var(--font-size-xs);
            color: var(--text-muted);
        }

        .notification-time {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .notification-time i {
            font-size: 0.9em;
        }

        .notification-actions {
            display: flex;
            gap: var(--space-xs);
            opacity: 0;
            transition: opacity var(--transition-fast);
        }

        .notification-item:hover .notification-actions {
            opacity: 1;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            transition: all var(--transition-fast);
        }

        .action-btn:hover {
            background: var(--neutral-100);
            color: var(--text-primary);
            transform: translateY(-1px);
        }

        .action-btn.delete:hover {
            background: var(--error);
            color: white;
            border-color: var(--error);
        }

        .action-btn.read:hover {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        .unread-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--primary-500);
            animation: pulse 2s infinite;
        }

        /* ============================================
           EMPTY & LOADING STATES
           ============================================ */
        .empty-state {
            padding: var(--space-2xl) var(--space-xl);
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state-icon {
            font-size: 48px;
            color: var(--neutral-300);
            margin-bottom: var(--space-lg);
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: var(--font-size-xl);
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: var(--space-sm);
        }

        .empty-state p {
            font-size: var(--font-size-base);
            margin-bottom: var(--space-lg);
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        .loading-state {
            padding: var(--space-2xl);
            text-align: center;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--border-color);
            border-top-color: var(--primary-500);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto var(--space-lg);
        }

        /* ============================================
           FOOTER
           ============================================ */
        .page-footer {
            text-align: center;
            padding: var(--space-lg);
            color: var(--text-muted);
            font-size: var(--font-size-sm);
            border-top: 1px solid var(--border-color);
            background: var(--bg-card);
            border-radius: var(--border-radius-lg);
            margin-top: auto;
        }

        /* ============================================
           TOAST NOTIFICATIONS
           ============================================ */
        .toast-container {
            position: fixed;
            bottom: var(--space-lg);
            right: var(--space-lg);
            z-index: var(--z-toast);
            display: flex;
            flex-direction: column;
            gap: var(--space-sm);
        }

        @media (max-width: 640px) {
            .toast-container {
                left: var(--space-md);
                right: var(--space-md);
                bottom: var(--space-md);
            }
        }

        .toast {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-md);
            padding: var(--space-md);
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: var(--space-md);
            min-width: 300px;
            max-width: 400px;
            animation: slideInRight 0.3s ease;
            transform: translateX(0);
            transition: transform var(--transition-base), opacity var(--transition-base);
        }

        @media (max-width: 640px) {
            .toast {
                min-width: auto;
                max-width: 100%;
            }
        }

        .toast.hiding {
            transform: translateX(100%);
            opacity: 0;
        }

        .toast-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .toast.error .toast-icon {
            background: rgba(239, 68, 68, 0.1);
            color: var(--error);
        }

        .toast.info .toast-icon {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .toast-content {
            flex: 1;
            font-size: var(--font-size-sm);
            color: var(--text-primary);
        }

        .toast-close {
            color: var(--text-muted);
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--border-radius-sm);
            transition: background-color var(--transition-fast);
        }

        .toast-close:hover {
            background: var(--neutral-100);
            color: var(--text-primary);
        }

        /* ============================================
           ANIMATIONS
           ============================================ */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        /* ============================================
           SCROLLBAR STYLING
           ============================================ */
        .notifications-container::-webkit-scrollbar {
            width: 6px;
        }

        .notifications-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .notifications-container::-webkit-scrollbar-thumb {
            background: var(--neutral-300);
            border-radius: 3px;
        }

        .notifications-container::-webkit-scrollbar-thumb:hover {
            background: var(--neutral-400);
        }

        [data-theme="dark"] .notifications-container::-webkit-scrollbar-thumb {
            background: var(--neutral-600);
        }

        [data-theme="dark"] .notifications-container::-webkit-scrollbar-thumb:hover {
            background: var(--neutral-500);
        }

        /* ============================================
           RESPONSIVE ADJUSTMENTS
           ============================================ */
        @media (max-width: 768px) {
            .page-header {
                padding: var(--space-lg);
            }

            .content-header {
                padding: var(--space-md);
                flex-direction: column;
                align-items: stretch;
            }

            .filter-actions {
                flex-wrap: wrap;
            }

            .notification-item {
                padding: var(--space-md);
            }
        }

        @media (max-width: 480px) {
            .page-container {
                padding: var(--space-sm);
            }

            .page-header,
            .main-content {
                border-radius: var(--border-radius-md);
            }

            .btn {
                padding: 8px 16px;
                font-size: var(--font-size-xs);
            }

            .notification-content {
                gap: var(--space-sm);
            }
        }
    </style>
</head>

<body>
    <div class="page-container">
        <!-- Header Section -->
        <header class="page-header">
            <div class="header-content">
                <div class="header-info">
                    <div class="header-title">
                        <h1>Notifikasi</h1>
                        <span id="badgeCount" class="notification-count" style="display: none;">0</span>
                    </div>
                    <p class="header-subtitle">Kelola notifikasi sistem dan aktivitas terbaru</p>

                    <div class="header-actions">
                        <button class="btn btn-primary" onclick="testNotification()">
                            <i class="fas fa-bolt"></i> Buat Notifikasi Test
                        </button>
                        <button class="btn btn-secondary" onclick="markAllRead()">
                            <i class="fas fa-check-double"></i> Tandai Semua Dibaca
                        </button>
                        <button class="btn btn-secondary" onclick="refreshNotifications()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>

                <div class="header-stats">
                    <button class="btn btn-icon" onclick="toggleTheme()" title="Ubah tema">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div class="filter-section">
                    <select class="filter-select" onchange="filterNotifications(this.value)">
                        <option value="all">Semua Notifikasi</option>
                        <option value="unread">Belum Dibaca</option>
                        <option value="read">Sudah Dibaca</option>
                        <option value="system">Sistem</option>
                        <option value="article">Artikel</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button class="btn btn-secondary btn-sm" onclick="clearAllNotifications()">
                        <i class="fas fa-trash"></i> Hapus Semua
                    </button>
                </div>
            </div>

            <!-- Notifications List -->
            <div class="notifications-container">
                <div id="notifList" class="notifications-list">
                    <div class="loading-state">
                        <div class="loading-spinner"></div>
                        <p>Memuat notifikasi...</p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="page-footer">
            <p>&copy; <?php echo date('Y'); ?> Wakanda Blog • Sistem Notifikasi</p>
        </footer>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // ============================================
        // GLOBAL VARIABLES & CONFIGURATION
        // ============================================
        const API_URL = 'notifications.php';
        let currentFilter = 'all';
        let isLoading = false;

        // ============================================
        // THEME MANAGEMENT
        // ============================================
        function initTheme() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            updateThemeIcon(savedTheme);
        }

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
            showToast('Tema diubah ke ' + (newTheme === 'dark' ? 'gelap' : 'terang'), 'info');
        }

        function updateThemeIcon(theme) {
            const icon = document.querySelector('.btn-icon .fas');
            if (icon) {
                icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        }

        // ============================================
        // NOTIFICATION MANAGEMENT
        // ============================================
        async function loadNotifications() {
            if (isLoading) return;

            isLoading = true;
            showLoading();

            try {
                const response = await fetch(`${API_URL}?ajax=fetch&t=${Date.now()}`);
                const result = await response.json();

                if (result.status === 'success') {
                    setTimeout(() => {
                        renderNotifications(result.data);
                        updateBadge(result.unread);
                        isLoading = false;
                    }, 300); // Small delay for better UX
                } else {
                    showError('Gagal memuat notifikasi');
                    isLoading = false;
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Tidak dapat terhubung ke server');
                isLoading = false;
            }
        }

        function renderNotifications(notifications) {
            const container = document.getElementById('notifList');

            if (!notifications || notifications.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="far fa-bell"></i>
                        </div>
                        <h3>Tidak ada notifikasi</h3>
                        <p>Belum ada notifikasi yang tersedia. Kami akan memberi tahu Anda ketika ada aktivitas baru.</p>
                        <button class="btn btn-primary" onclick="testNotification()" style="margin-top: 20px;">
                            <i class="fas fa-bolt"></i> Buat Notifikasi Test
                        </button>
                    </div>
                `;
                return;
            }

            // Filter notifications based on current filter
            const filteredNotifications = filterNotificationList(notifications, currentFilter);

            if (filteredNotifications.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-filter"></i>
                        </div>
                        <h3>Tidak ditemukan</h3>
                        <p>Tidak ada notifikasi yang sesuai dengan filter "${currentFilter}".</p>
                        <button class="btn btn-secondary" onclick="currentFilter = 'all'; loadNotifications()" style="margin-top: 20px;">
                            <i class="fas fa-eye"></i> Lihat Semua
                        </button>
                    </div>
                `;
                return;
            }

            let html = '';

            filteredNotifications.forEach(notif => {
                const isUnread = notif.is_read == 0;
                const iconType = getIconType(notif.type);

                html += `
                    <div class="notification-item ${isUnread ? 'unread' : ''}" onclick="markAsRead(${notif.id})">
                        <div class="notification-content">
                            <div class="notification-icon ${iconType.class}">
                                <i class="${iconType.icon}"></i>
                            </div>
                            
                            <div class="notification-details">
                                <div class="notification-title">
                                    ${escapeHtml(notif.title)}
                                    ${isUnread ? '<span class="unread-badge"></span>' : ''}
                                </div>
                                <div class="notification-message">${escapeHtml(notif.message)}</div>
                                <div class="notification-meta">
                                    <span class="notification-time">
                                        <i class="far fa-clock"></i> ${notif.time_ago}
                                    </span>
                                    <span class="notification-type">${getTypeLabel(notif.type)}</span>
                                </div>
                            </div>
                            
                            <div class="notification-actions">
                                <button class="action-btn read" onclick="event.stopPropagation(); markAsRead(${notif.id})" title="Tandai dibaca">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="action-btn delete" onclick="event.stopPropagation(); deleteNotification(${notif.id})" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;

            // Add fade-in animation for each item
            setTimeout(() => {
                const items = container.querySelectorAll('.notification-item');
                items.forEach((item, index) => {
                    item.style.animationDelay = `${index * 50}ms`;
                });
            }, 10);
        }

        function filterNotificationList(notifications, filter) {
            switch (filter) {
                case 'unread':
                    return notifications.filter(n => n.is_read == 0);
                case 'read':
                    return notifications.filter(n => n.is_read == 1);
                case 'system':
                    return notifications.filter(n => n.type === 'system');
                case 'article':
                    return notifications.filter(n => n.type === 'new_article');
                default:
                    return notifications;
            }
        }

        function filterNotifications(filter) {
            currentFilter = filter;
            loadNotifications();
            showToast(`Menampilkan: ${getFilterLabel(filter)}`, 'info');
        }

        function getFilterLabel(filter) {
            const labels = {
                'all': 'Semua',
                'unread': 'Belum dibaca',
                'read': 'Sudah dibaca',
                'system': 'Sistem',
                'article': 'Artikel'
            };
            return labels[filter] || filter;
        }

        function getIconType(type) {
            const types = {
                'system': {
                    class: 'system',
                    icon: 'fas fa-cog'
                },
                'new_article': {
                    class: 'article',
                    icon: 'fas fa-newspaper'
                },
                'like': {
                    class: 'like',
                    icon: 'fas fa-heart'
                },
                'comment': {
                    class: 'comment',
                    icon: 'fas fa-comment'
                },
                'info': {
                    class: 'system',
                    icon: 'fas fa-info-circle'
                },
                'success': {
                    class: 'article',
                    icon: 'fas fa-check-circle'
                },
                'warning': {
                    class: 'like',
                    icon: 'fas fa-exclamation-triangle'
                },
                'error': {
                    class: 'like',
                    icon: 'fas fa-times-circle'
                }
            };
            return types[type] || {
                class: 'system',
                icon: 'fas fa-bell'
            };
        }

        function getTypeLabel(type) {
            const labels = {
                'system': 'Sistem',
                'new_article': 'Artikel Baru',
                'like': 'Suka',
                'comment': 'Komentar',
                'info': 'Informasi',
                'success': 'Berhasil',
                'warning': 'Peringatan',
                'error': 'Error'
            };
            return labels[type] || 'Notifikasi';
        }

        // ============================================
        // NOTIFICATION ACTIONS
        // ============================================
        async function markAsRead(id) {
            try {
                const formData = new FormData();
                formData.append('id', id);

                await fetch(`${API_URL}?ajax=read`, {
                    method: 'POST',
                    body: formData
                });

                loadNotifications();
                showToast('Notifikasi ditandai sebagai dibaca', 'success');
            } catch (error) {
                console.error('Error:', error);
                showToast('Gagal menandai sebagai dibaca', 'error');
            }
        }

        async function markAllRead() {
            if (!confirm('Tandai semua notifikasi sebagai sudah dibaca?')) return;

            try {
                await fetch(`${API_URL}?ajax=read_all`);
                loadNotifications();
                showToast('Semua notifikasi telah ditandai dibaca', 'success');
            } catch (error) {
                console.error('Error:', error);
                showToast('Gagal menandai semua sebagai dibaca', 'error');
            }
        }

        async function deleteNotification(id) {
            if (!confirm('Hapus notifikasi ini?')) return;

            try {
                const formData = new FormData();
                formData.append('id', id);

                await fetch(`${API_URL}?ajax=delete`, {
                    method: 'POST',
                    body: formData
                });

                loadNotifications();
                showToast('Notifikasi berhasil dihapus', 'success');
            } catch (error) {
                console.error('Error:', error);
                showToast('Gagal menghapus notifikasi', 'error');
            }
        }

        async function clearAllNotifications() {
            if (!confirm('Hapus semua notifikasi? Tindakan ini tidak dapat dibatalkan.')) return;

            try {
                // Get all notification IDs
                const notifications = await getNotifications();
                for (const notif of notifications) {
                    const formData = new FormData();
                    formData.append('id', notif.id);
                    await fetch(`${API_URL}?ajax=delete`, {
                        method: 'POST',
                        body: formData
                    });
                }

                loadNotifications();
                showToast('Semua notifikasi telah dihapus', 'success');
            } catch (error) {
                console.error('Error:', error);
                showToast('Gagal menghapus semua notifikasi', 'error');
            }
        }

        async function getNotifications() {
            const response = await fetch(`${API_URL}?ajax=fetch&t=${Date.now()}`);
            const result = await response.json();
            return result.data || [];
        }

        async function testNotification() {
            try {
                const response = await fetch(`${API_URL}?ajax=test`);
                const result = await response.json();

                if (result.status === 'success') {
                    showToast('Notifikasi test berhasil dibuat', 'success');
                    loadNotifications();
                } else {
                    showToast('Gagal membuat notifikasi test', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('Tidak dapat terhubung ke server', 'error');
            }
        }

        function refreshNotifications() {
            loadNotifications();
            showToast('Memperbarui notifikasi...', 'info');
        }

        // ============================================
        // UI HELPER FUNCTIONS
        // ============================================
        function updateBadge(count) {
            const badge = document.getElementById('badgeCount');
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';

            // Update page title
            document.title = count > 0 ? `(${count}) Notifikasi • Wakanda Blog` : 'Notifikasi • Wakanda Blog';
        }

        function showLoading() {
            const container = document.getElementById('notifList');
            container.innerHTML = `
                <div class="loading-state">
                    <div class="loading-spinner"></div>
                    <p>Memuat notifikasi...</p>
                </div>
            `;
        }

        function showError(message) {
            const container = document.getElementById('notifList');
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3>Terjadi Kesalahan</h3>
                    <p>${message}</p>
                    <button class="btn btn-primary" onclick="loadNotifications()" style="margin-top: 20px;">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </button>
                </div>
            `;
        }

        // ============================================
        // TOAST SYSTEM
        // ============================================
        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toastId = 'toast-' + Date.now();

            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.id = toastId;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas ${getToastIcon(type)}"></i>
                </div>
                <div class="toast-content">${message}</div>
                <button class="toast-close" onclick="removeToast('${toastId}')">
                    <i class="fas fa-times"></i>
                </button>
            `;

            container.appendChild(toast);

            // Auto remove after 5 seconds
            setTimeout(() => {
                removeToast(toastId);
            }, 5000);
        }

        function removeToast(id) {
            const toast = document.getElementById(id);
            if (toast) {
                toast.classList.add('hiding');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }
        }

        function getToastIcon(type) {
            const icons = {
                'success': 'fa-check-circle',
                'error': 'fa-exclamation-circle',
                'info': 'fa-info-circle',
                'warning': 'fa-exclamation-triangle'
            };
            return icons[type] || 'fa-info-circle';
        }

        // ============================================
        // UTILITY FUNCTIONS
        // ============================================
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // ============================================
        // INITIALIZATION
        // ============================================
        document.addEventListener('DOMContentLoaded', () => {
            initTheme();
            loadNotifications();

            // Auto-refresh every 30 seconds
            setInterval(() => {
                if (!isLoading && document.visibilityState === 'visible') {
                    loadNotifications();
                }
            }, 30000);

            // Refresh when page becomes visible
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    loadNotifications();
                }
            });
        });
    </script>
</body>

</html>
<?php require_once 'partials/footer.php'; ?>