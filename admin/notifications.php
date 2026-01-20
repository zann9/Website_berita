<?php
// =========================================================
// FILE: notifications.php - MENGGUNAKAN TABEL notifications
// =========================================================

ob_start();
session_start();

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
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .notif-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .notif-header {
            padding: 20px;
            background: white;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notif-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), #3a56d4);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }

        .header-title h2 {
            color: var(--dark);
            font-size: 22px;
            margin-bottom: 5px;
        }

        .header-title p {
            color: var(--gray);
            font-size: 13px;
        }

        .badge {
            background: var(--danger);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-left: 10px;
        }

        .btn-group {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: #3a56d4;
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .notif-list {
            max-height: 65vh;
            overflow-y: auto;
            padding: 10px;
        }

        .notif-item {
            padding: 18px;
            margin-bottom: 10px;
            border-radius: 12px;
            background: white;
            border: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
        }

        .notif-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        .notif-item.unread {
            background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
            border-left: 4px solid var(--primary);
        }

        .n-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .type-system {
            background: #e8f4fc;
            color: var(--info);
        }

        .type-new_article {
            background: #e8f6ef;
            color: var(--success);
        }

        .type-like {
            background: #fef2f2;
            color: var(--danger);
        }

        .type-comment {
            background: #f0f7ff;
            color: var(--primary);
        }

        .n-content {
            flex: 1;
        }

        .n-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .n-title {
            font-weight: 700;
            font-size: 15px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .n-message {
            font-size: 14px;
            color: var(--gray);
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .n-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .n-time {
            font-size: 12px;
            color: #adb5bd;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .n-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 13px;
            padding: 5px;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .action-btn:hover {
            background: #f0f0f0;
            color: var(--primary);
        }

        .n-unread-dot {
            width: 10px;
            height: 10px;
            background: var(--primary);
            border-radius: 50%;
            position: absolute;
            right: 15px;
            top: 15px;
        }

        .empty-state {
            padding: 60px 20px;
            text-align: center;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .loading {
            padding: 40px;
            text-align: center;
            color: var(--gray);
        }

        .loading i {
            font-size: 24px;
            margin-bottom: 15px;
        }

        /* Scrollbar styling */
        .notif-list::-webkit-scrollbar {
            width: 8px;
        }

        .notif-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .notif-list::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .notif-list::-webkit-scrollbar-thumb:hover {
            background: #a1a1a1;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .notif-container {
                border-radius: 12px;
            }

            .notif-header {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }

            .btn-group {
                width: 100%;
                justify-content: center;
            }

            .btn {
                padding: 8px 15px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>
    <div class="notif-container">
        <div class="notif-header">
            <div class="header-left">
                <div class="notif-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="header-title">
                    <h2>Notifikasi <span id="badgeCount" class="badge" style="display:none">0</span></h2>
                    <p>Notifikasi dari sistem dan aktivitas</p>
                </div>
            </div>
            <div class="btn-group">
                <button class="btn btn-primary" onclick="testNotification()">
                    <i class="fas fa-bolt"></i> Test
                </button>
                <button class="btn btn-success" onclick="markAllRead()">
                    <i class="fas fa-check-double"></i> Tandai Semua
                </button>
            </div>
        </div>

        <div id="notifList" class="notif-list">
            <div class="loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat notifikasi...</p>
            </div>
        </div>
    </div>

    <script>
        const API_URL = 'notifications.php';

        // Fungsi untuk memuat notifikasi
        async function loadNotifications() {
            try {
                showLoading();
                const response = await fetch(`${API_URL}?ajax=fetch&t=${Date.now()}`);
                const result = await response.json();

                if (result.status === 'success') {
                    renderNotifications(result.data);
                    updateBadge(result.unread);
                } else {
                    showError('Gagal memuat notifikasi: ' + (result.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Tidak dapat terhubung ke server');
            }
        }

        // Fungsi untuk merender notifikasi
        function renderNotifications(notifications) {
            const container = document.getElementById('notifList');

            if (!notifications || notifications.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="far fa-bell-slash"></i>
                        <h3>Tidak ada notifikasi</h3>
                        <p>Belum ada notifikasi yang tersedia</p>
                        <button class="btn btn-primary" onclick="testNotification()" style="margin-top: 15px;">
                            <i class="fas fa-bolt"></i> Buat Notifikasi Test
                        </button>
                    </div>
                `;
                return;
            }

            let html = '';

            notifications.forEach(notif => {
                const isUnread = notif.is_read == 0;

                // Tentukan ikon berdasarkan tipe
                let iconClass = '';
                let typeClass = '';

                switch (notif.type) {
                    case 'new_article':
                        iconClass = 'fas fa-newspaper';
                        typeClass = 'type-new_article';
                        break;
                    case 'system':
                        iconClass = 'fas fa-cog';
                        typeClass = 'type-system';
                        break;
                    case 'info':
                        iconClass = 'fas fa-info-circle';
                        typeClass = 'type-system';
                        break;
                    case 'success':
                        iconClass = 'fas fa-check-circle';
                        typeClass = 'type-new_article';
                        break;
                    case 'warning':
                        iconClass = 'fas fa-exclamation-triangle';
                        typeClass = 'type-like';
                        break;
                    case 'error':
                        iconClass = 'fas fa-times-circle';
                        typeClass = 'type-like';
                        break;
                    default:
                        iconClass = 'fas fa-bell';
                        typeClass = 'type-system';
                }

                html += `
                    <div class="notif-item ${isUnread ? 'unread' : ''}" onclick="markAsRead(${notif.id})">
                        <div class="n-icon ${typeClass}">
                            <i class="${iconClass}"></i>
                        </div>
                        <div class="n-content">
                            <div class="n-header">
                                <div class="n-title">${escapeHtml(notif.title)}</div>
                            </div>
                            <div class="n-message">${escapeHtml(notif.message)}</div>
                            <div class="n-meta">
                                <span class="n-time">
                                    <i class="far fa-clock"></i> ${notif.time_ago}
                                </span>
                                <div class="n-actions">
                                    <button class="action-btn" onclick="event.stopPropagation(); deleteNotification(${notif.id})" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        ${isUnread ? '<div class="n-unread-dot"></div>' : ''}
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        // Fungsi untuk update badge
        function updateBadge(count) {
            const badge = document.getElementById('badgeCount');
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline-block' : 'none';

            // Update title page
            document.title = count > 0 ? `(${count}) Notifikasi` : 'Notifikasi';
        }

        // Fungsi untuk menandai sebagai dibaca
        async function markAsRead(id) {
            try {
                const formData = new FormData();
                formData.append('id', id);

                await fetch(`${API_URL}?ajax=read`, {
                    method: 'POST',
                    body: formData
                });

                // Reload notifikasi
                loadNotifications();
            } catch (error) {
                console.error('Error:', error);
            }
        }

        // Fungsi untuk menandai semua sebagai dibaca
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

        // Fungsi untuk menghapus notifikasi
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

        // Fungsi untuk test notifikasi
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

        // Fungsi untuk menampilkan loading
        function showLoading() {
            const container = document.getElementById('notifList');
            container.innerHTML = `
                <div class="loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Memuat notifikasi...</p>
                </div>
            `;
        }

        // Fungsi untuk menampilkan error
        function showError(message) {
            const container = document.getElementById('notifList');
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Terjadi Kesalahan</h3>
                    <p>${message}</p>
                    <button class="btn btn-primary" onclick="loadNotifications()" style="margin-top: 15px;">
                        <i class="fas fa-redo"></i> Coba Lagi
                    </button>
                </div>
            `;
        }

        // Fungsi untuk menampilkan toast
        function showToast(message, type = 'info') {
            // Hapus toast sebelumnya
            const existingToast = document.querySelector('.toast');
            if (existingToast) existingToast.remove();

            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.innerHTML = `
                <div class="toast-content">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                    <span>${message}</span>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;

            document.body.appendChild(toast);

            // Animasi masuk
            setTimeout(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';
            }, 10);

            // Auto remove setelah 3 detik
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(20px)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Fungsi untuk escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Load notifikasi saat halaman dimuat
        document.addEventListener('DOMContentLoaded', loadNotifications);

        // Auto-refresh setiap 5 detik
        setInterval(loadNotifications, 5000);

        // Tambah style untuk toast
        const style = document.createElement('style');
        style.textContent = `
            .toast {
                position: fixed;
                bottom: 30px;
                right: 30px;
                background: white;
                padding: 15px 20px;
                border-radius: 10px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.2);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 15px;
                min-width: 300px;
                z-index: 9999;
                opacity: 0;
                transform: translateY(20px);
                transition: all 0.3s ease;
            }
            
            .toast-success {
                border-left: 4px solid var(--success);
            }
            
            .toast-error {
                border-left: 4px solid var(--danger);
            }
            
            .toast-info {
                border-left: 4px solid var(--info);
            }
            
            .toast-content {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .toast-content i {
                font-size: 18px;
            }
            
            .toast-success .toast-content i { color: var(--success); }
            .toast-error .toast-content i { color: var(--danger); }
            .toast-info .toast-content i { color: var(--info); }
            
            .toast-close {
                background: none;
                border: none;
                color: #999;
                cursor: pointer;
                font-size: 14px;
                padding: 5px;
            }
            
            .toast-close:hover {
                color: var(--dark);
            }
        `;
        document.head.appendChild(style);
    </script>
</body>

</html>