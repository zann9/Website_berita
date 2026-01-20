<?php
// admin/media.php
require_once '../config.php';

// Cek login dan role admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login_admin.php');
    exit;
}

// Dapatkan data user
$user = getCurrentUser();
$db = getDB();

// Handle file upload
$upload_message = '';
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    $upload_dir = '../uploads/media/';

    // Buat direktori jika belum ada
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file = $_FILES['media_file'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4'];
    $max_size = 10 * 1024 * 1024; // 10MB

    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file['type'], $allowed_types)) {
            if ($file['size'] <= $max_size) {
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid('media_') . '_' . time() . '.' . $file_extension;
                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Simpan ke database
                    $caption = $_POST['media_title'] ?: $file['name'];
                    $alt_text = $_POST['alt_text'] ?: '';

                    // Path relatif bersih
                    $file_path = 'uploads/media/' . $new_filename;

                    $file_size = $file['size'];
                    $mime_type = $file['type']; // Menggunakan mime_type

                    // PERBAIKAN: Menggunakan kolom 'mime_type' sesuai error terakhir
                    $stmt = $db->prepare('INSERT INTO media (caption, filepath, filename, filesize, mime_type, alt_text, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                    $stmt->execute([$caption, $file_path, $new_filename, $file_size, $mime_type, $alt_text, $user['id']]);

                    $upload_message = 'File berhasil diupload!';
                } else {
                    $upload_error = 'Gagal memindahkan file.';
                }
            } else {
                $upload_error = 'File terlalu besar. Maksimal 10MB.';
            }
        } else {
            $upload_error = 'Tipe file tidak diizinkan.';
        }
    } else {
        $upload_error = 'Error upload: ' . $file['error'];
    }
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $media_id = intval($_GET['id']);

    // Ambil info file
    $stmt = $db->prepare('SELECT filepath FROM media WHERE id = ?');
    $stmt->execute([$media_id]);
    $media = $stmt->fetch();

    if ($media) {
        // Normalisasi path untuk penghapusan (bersihkan ../ jika ada di database)
        $clean_path = ltrim(str_replace('../', '', $media['filepath']), '/');
        $file_path = '../' . $clean_path;

        if (file_exists($file_path)) {
            unlink($file_path);
        }

        // Hapus dari database
        $stmt = $db->prepare('DELETE FROM media WHERE id = ?');
        $stmt->execute([$media_id]);

        $upload_message = 'Media berhasil dihapus!';
    }
}

// Pagination
$per_page = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// Build query
$where = ['1=1'];
$params = [];

if (!empty($search)) {
    // Cari berdasarkan caption atau filename
    $where[] = '(caption LIKE ? OR filename LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($type_filter !== 'all') {
    if ($type_filter === 'image') {
        // PERBAIKAN: Menggunakan mime_type
        $where[] = 'mime_type LIKE "image/%"';
    } elseif ($type_filter === 'video') {
        // PERBAIKAN: Menggunakan mime_type
        $where[] = 'mime_type LIKE "video/%"';
    }
}

$where_clause = implode(' AND ', $where);

// Total count
$count_query = "SELECT COUNT(*) as total FROM media WHERE {$where_clause}";
$count_stmt = $db->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key + 1, $value);
}
$count_stmt->execute();
$total_media = $count_stmt->fetch()['total'];
$total_pages = ceil($total_media / $per_page);

// Get media files
$query = "SELECT m.*, u.username 
          FROM media m 
          LEFT JOIN users u ON m.uploaded_by = u.id 
          WHERE {$where_clause} 
          ORDER BY m.created_at DESC 
          LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$media_files = $stmt->fetchAll();

// Stats - PERBAIKAN: Menggunakan 'mime_type' dan 'filesize'
$stmt = $db->query('SELECT COUNT(*) as total FROM media');
$total_files = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM media WHERE mime_type LIKE "image/%"');
$total_images = $stmt->fetch()['total'];

$stmt = $db->query('SELECT COUNT(*) as total FROM media WHERE mime_type LIKE "video/%"');
$total_videos = $stmt->fetch()['total'];

$stmt = $db->query('SELECT SUM(filesize) as total FROM media');
$total_size = $stmt->fetch()['total'] ?: 0;

$pageTitle = 'Media Gallery';
$pageDescription = 'Kelola file media dan gambar';
require_once '../partials/header.php';
?>

<style>
    /* Inherit dashboard styles */
    :root {
        --dash-primary: #dc2626;
        --dash-primary-dark: #991b1b;
        --dash-accent: #fee2e2;
        --dash-bg: #f8fafc;
        --dash-surface: #ffffff;
        --dash-text: #1e293b;
        --dash-text-muted: #64748b;
        --dash-border: #e2e8f0;
        --dash-sidebar: #ffffff;
        --dash-radius: 16px;
        --dash-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    /* === DARK MODE CONFIGURATION (WAJIB JALAN) === */
    body.dark-mode {
        --dash-bg: #0f172a !important;
        --dash-surface: #1e293b !important;
        --dash-text: #f1f5f9 !important;
        --dash-text-muted: #94a3b8 !important;
        --dash-border: #334155 !important;
        --dash-sidebar: #0f0f0f !important;
        background-color: var(--dash-bg) !important;
        color: var(--dash-text) !important;
    }

    body.dark-mode .admin-sidebar,
    body.dark-mode .stat-box,
    body.dark-mode .panel-card,
    body.dark-mode .welcome-card,
    body.dark-mode .modern-table th,
    body.dark-mode .modern-table td,
    body.dark-mode .media-item,
    body.dark-mode .upload-zone,
    body.dark-mode .filter-bar,
    body.dark-mode .modal-content,
    body.dark-mode .filter-input,
    body.dark-mode .filter-select,
    body.dark-mode .form-control,
    body.dark-mode .floating-theme-btn {
        background-color: var(--dash-surface) !important;
        border-color: var(--dash-border) !important;
        color: var(--dash-text) !important;
    }

    /* Fix icons in dark mode */
    body.dark-mode .stat-icon-wrap {
        background-color: rgba(220, 38, 38, 0.2);
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background-color: var(--dash-bg);
        color: var(--dash-text);
        margin: 0;
        padding: 0;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .dashboard-wrapper {
        display: flex;
        min-height: calc(100vh - 80px);
    }

    .admin-sidebar {
        width: 260px;
        background: var(--dash-sidebar);
        border-right: 1px solid var(--dash-border);
        padding: 1.5rem;
        flex-shrink: 0;
        height: calc(100vh - 80px);
        position: sticky;
        top: 80px;
        overflow-y: auto;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .sidebar-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--dash-text-muted);
        margin: 1.5rem 0 0.5rem;
        font-weight: 700;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0.8rem 1rem;
        border-radius: 10px;
        text-decoration: none;
        color: var(--dash-text);
        font-weight: 500;
        transition: 0.2s;
        margin-bottom: 0.25rem;
    }

    .nav-item:hover,
    .nav-item.active {
        background: rgba(220, 38, 38, 0.1);
        color: var(--dash-primary);
    }

    .nav-item i {
        width: 20px;
        text-align: center;
    }

    .admin-main {
        flex: 1;
        padding: 2rem;
        min-width: 0;
    }

    .welcome-card {
        background: linear-gradient(135deg, var(--dash-primary), #7f1d1d);
        color: white !important;
        border-radius: var(--dash-radius);
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 10px 25px rgba(220, 38, 38, 0.3);
    }

    .welcome-card h1 {
        margin: 0 0 0.5rem;
        font-size: 1.8rem;
        color: white !important;
    }

    .welcome-card p {
        margin: 0;
        opacity: 0.9;
        color: rgba(255, 255, 255, 0.9) !important;
    }

    .stats-grid-wrapper {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-box {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: var(--dash-radius);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        transition: 0.3s;
    }

    .stat-box:hover {
        transform: translateY(-5px);
        border-color: var(--dash-primary);
    }

    .stat-icon-wrap {
        width: 45px;
        height: 45px;
        background: var(--dash-accent);
        color: var(--dash-primary);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        margin-bottom: 1rem;
    }

    .stat-val {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 0.25rem;
        color: var(--dash-text);
    }

    .stat-lbl {
        color: var(--dash-text-muted);
        font-size: 0.9rem;
        font-weight: 600;
    }

    .panel-card {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: var(--dash-radius);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .panel-head {
        padding: 1.25rem;
        border-bottom: 1px solid var(--dash-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 700;
    }

    /* Upload Zone */
    .upload-zone {
        background: var(--dash-surface);
        border: 2px dashed var(--dash-border);
        border-radius: var(--dash-radius);
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        transition: 0.3s;
        margin-bottom: 2rem;
    }

    .upload-zone:hover {
        border-color: var(--dash-primary);
        background: rgba(220, 38, 38, 0.05);
    }

    .upload-zone.dragover {
        border-color: var(--dash-primary);
        background: rgba(220, 38, 38, 0.1);
    }

    .upload-icon {
        font-size: 3rem;
        color: var(--dash-primary);
        margin-bottom: 1rem;
    }

    .upload-text {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--dash-text);
    }

    .upload-hint {
        color: var(--dash-text-muted);
        font-size: 0.9rem;
    }

    #file_input {
        display: none;
    }

    /* Filter Bar */
    .filter-bar {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: var(--dash-radius);
        padding: 1.5rem;
        margin-bottom: 2rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-input {
        flex: 1;
        min-width: 200px;
        padding: 0.7rem 1rem;
        border: 1px solid var(--dash-border);
        border-radius: 8px;
        font-size: 0.95rem;
        background: var(--dash-bg);
        color: var(--dash-text);
    }

    .filter-select {
        padding: 0.7rem 1rem;
        border: 1px solid var(--dash-border);
        border-radius: 8px;
        font-size: 0.95rem;
        background: var(--dash-bg);
        color: var(--dash-text);
        cursor: pointer;
    }

    .btn-primary {
        padding: 0.7rem 1.5rem;
        background: var(--dash-primary);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s;
    }

    .btn-primary:hover {
        background: var(--dash-primary-dark);
        transform: translateY(-2px);
    }

    /* Media Grid */
    .media-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .media-item {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: var(--dash-radius);
        overflow: hidden;
        transition: 0.3s;
        cursor: pointer;
    }

    .media-item:hover {
        transform: translateY(-5px);
        box-shadow: var(--dash-shadow);
        border-color: var(--dash-primary);
    }

    .media-thumb {
        width: 100%;
        height: 200px;
        object-fit: cover;
        background: var(--dash-bg);
    }

    .media-info {
        padding: 1rem;
    }

    .media-title {
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--dash-text);
    }

    .media-meta {
        font-size: 0.8rem;
        color: var(--dash-text-muted);
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.75rem;
    }

    .media-actions {
        display: flex;
        gap: 0.5rem;
    }

    .btn-sm {
        padding: 0.4rem 0.8rem;
        font-size: 0.8rem;
        border: 1px solid var(--dash-border);
        border-radius: 6px;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
        color: var(--dash-text);
        background: transparent;
    }

    .btn-sm:hover {
        border-color: var(--dash-primary);
        color: var(--dash-primary);
    }

    .btn-danger {
        color: #dc2626;
        border-color: #dc2626;
    }

    .btn-danger:hover {
        background: #dc2626;
        color: white;
    }

    /* Pagination */
    .pagination {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
        margin-top: 2rem;
    }

    .page-link {
        padding: 0.5rem 1rem;
        border: 1px solid var(--dash-border);
        border-radius: 8px;
        text-decoration: none;
        color: var(--dash-text);
        transition: 0.2s;
    }

    .page-link.active {
        background: var(--dash-primary);
        color: white;
        border-color: var(--dash-primary);
    }

    .page-link:hover {
        border-color: var(--dash-primary);
        color: var(--dash-primary);
    }

    /* Alert Messages */
    .alert {
        padding: 1rem 1.5rem;
        border-radius: var(--dash-radius);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.7);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }

    .modal.active {
        display: flex;
    }

    .modal-content {
        background: var(--dash-surface);
        border-radius: var(--dash-radius);
        padding: 2rem;
        max-width: 500px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .modal-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--dash-text);
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--dash-text-muted);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--dash-text);
    }

    .form-control {
        width: 100%;
        padding: 0.7rem 1rem;
        border: 1px solid var(--dash-border);
        border-radius: 8px;
        font-size: 0.95rem;
        background: var(--dash-bg);
        color: var(--dash-text);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--dash-primary);
    }

    /* Floating Theme Button */
    .floating-theme-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 1000;
        color: var(--dash-text-muted);
        transition: 0.3s;
    }

    .floating-theme-btn:hover {
        transform: rotate(15deg) scale(1.1);
        color: var(--dash-primary);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .dashboard-wrapper {
            flex-direction: column;
        }

        .admin-sidebar {
            width: 100%;
            height: auto;
            position: relative;
            display: none;
        }

        .admin-sidebar.active {
            display: flex;
        }

        .admin-main {
            padding: 1rem;
        }

        .stats-grid-wrapper {
            grid-template-columns: 1fr;
        }

        .media-grid {
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        }

        .filter-bar {
            flex-direction: column;
        }

        .filter-input,
        .filter-select {
            width: 100%;
        }
    }

    .sidebar-toggle-btn {
        display: none;
    }

    @media (max-width: 768px) {
        .sidebar-toggle-btn {
            display: block;
            width: 100%;
            padding: 10px;
            background: var(--dash-surface);
            border: 1px solid var(--dash-border);
            margin-bottom: 1rem;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            color: var(--dash-text);
        }
    }
</style>

<div class="admin-container">

    <button class="sidebar-toggle-btn" onclick="document.querySelector('.admin-sidebar').classList.toggle('active')">
        <i class="fas fa-bars"></i> Menu Admin
    </button>

    <button class="floating-theme-btn" id="pageThemeToggle" title="Ganti Mode Gelap/Terang">
        <i class="fas fa-moon"></i>
    </button>

    <div class="dashboard-wrapper">

        <aside class="admin-sidebar">
            <div style="text-align:center; margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid var(--dash-border);">
                <div style="width:60px; height:60px; background:var(--dash-primary); border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.5rem;">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div style="font-weight:700; color: var(--dash-text);"><?php echo htmlspecialchars($user['username'] ?? ''); ?></div>
            </div>

            <div class="sidebar-label">MENU UTAMA</div>
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-home"></i> Dashboard
            </a>

            <div class="sidebar-label">KONTEN</div>
            <a href="articles_add.php" class="nav-item">
                <i class="fas fa-plus-circle"></i> Tulis Artikel
            </a>
            <a href="media.php" class="nav-item active">
                <i class="fas fa-images"></i> Media Galeri
            </a>
            <a href="articles_list.php" class="nav-item">
                <i class="fas fa-list"></i> Daftar Artikel
            </a>
            <a href="categories.php" class="nav-item">
                <i class="fas fa-folder"></i> Kategori
            </a>
            <a href="tags.php" class="nav-item">
                <i class="fas fa-tags"></i> Tags
            </a>

            <div class="sidebar-label">SISTEM</div>
            <a href="users.php" class="nav-item">
                <i class="fas fa-users"></i> Pengguna
            </a>
            <a href="comments.php" class="nav-item">
                <i class="fas fa-comments"></i> Komentar
            </a>
            <a href="settings.php" class="nav-item">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
            <a href="../logout.php" class="nav-item" style="color:var(--dash-primary); margin-top:auto;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </aside>

        <main class="admin-main">

            <div class="welcome-card">
                <h1>Media Gallery</h1>
                <p>Kelola file media, gambar, dan video untuk website Anda.</p>
            </div>

            <?php if ($upload_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($upload_message ?? ''); ?>
                </div>
            <?php endif; ?>

            <?php if ($upload_error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($upload_error ?? ''); ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid-wrapper">
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-file"></i></div>
                    <div class="stat-val"><?php echo number_format($total_files); ?></div>
                    <div class="stat-lbl">Total Files</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-image"></i></div>
                    <div class="stat-val"><?php echo number_format($total_images); ?></div>
                    <div class="stat-lbl">Gambar</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-video"></i></div>
                    <div class="stat-val"><?php echo number_format($total_videos); ?></div>
                    <div class="stat-lbl">Video</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-hdd"></i></div>
                    <div class="stat-val"><?php echo number_format($total_size / 1024 / 1024, 2); ?> MB</div>
                    <div class="stat-lbl">Storage</div>
                </div>
            </div>

            <div class="upload-zone" onclick="document.getElementById('file_input').click()" id="dropZone">
                <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                <div class="upload-text">Klik untuk upload atau drag & drop file</div>
                <div class="upload-hint">Support: JPG, PNG, GIF, WEBP, MP4 (Max 10MB)</div>
            </div>

            <div class="filter-bar">
                <form method="GET" style="display:flex; gap:1rem; flex:1; flex-wrap:wrap;">
                    <input type="text" name="search" class="filter-input" placeholder="Cari file..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    <select name="type" class="filter-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $type_filter === 'all' ? 'selected' : ''; ?>>Semua Tipe</option>
                        <option value="image" <?php echo $type_filter === 'image' ? 'selected' : ''; ?>>Gambar</option>
                        <option value="video" <?php echo $type_filter === 'video' ? 'selected' : ''; ?>>Video</option>
                    </select>
                    <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
                </form>
                <button type="button" class="btn-primary" onclick="document.getElementById('file_input').click()">
                    <i class="fas fa-plus"></i> Upload
                </button>
            </div>

            <div class="media-grid">
                <?php if ($media_files): ?>
                    <?php foreach ($media_files as $media):
                        $raw_path = $media['filepath'] ?? '';
                        $clean_path = ltrim(str_replace('../', '', $raw_path), '/');
                        $display_path = '../' . $clean_path;
                        $mime_type = $media['mime_type'] ?? '';
                        $filename = $media['filename'] ?? '';
                        $caption = $media['caption'] ?? $filename;
                        $alt_text = $media['alt_text'] ?? '';
                        $filesize = $media['filesize'] ?? 0;
                        $created_at = $media['created_at'] ?? '';
                    ?>
                        <div class="media-item" onclick="viewMedia(<?php echo $media['id']; ?>)">
                            <?php if (strpos($mime_type, 'image') !== false): ?>
                                <img src="<?php echo htmlspecialchars($display_path); ?>" alt="<?php echo htmlspecialchars($alt_text ?? ''); ?>" class="media-thumb">
                            <?php elseif (strpos($mime_type, 'video') !== false): ?>
                                <video class="media-thumb">
                                    <source src="<?php echo htmlspecialchars($display_path); ?>" type="<?php echo htmlspecialchars($mime_type ?? ''); ?>">
                                </video>
                                <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); font-size:3rem; color:white;">
                                    <i class="fas fa-play-circle"></i>
                                </div>
                            <?php endif; ?>

                            <div class="media-info">
                                <div class="media-title"><?php echo htmlspecialchars($caption ?? ''); ?></div>
                                <div class="media-meta">
                                    <span><?php echo number_format($filesize / 1024, 2); ?> KB</span>
                                    <span><?php echo date('d/m/Y', strtotime($created_at)); ?></span>
                                </div>
                                <div class="media-actions" onclick="event.stopPropagation()">
                                    <button class="btn-sm" onclick="copyUrl('<?php echo htmlspecialchars($display_path); ?>')">
                                        <i class="fas fa-link"></i> Copy URL
                                    </button>
                                    <a href="?delete=1&id=<?php echo $media['id']; ?>" class="btn-sm btn-danger" onclick="return confirm('Hapus file ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align:center; padding:3rem; color:var(--dash-text-muted);">
                        <i class="fas fa-folder-open" style="font-size:3rem; margin-bottom:1rem; opacity:0.3;"></i>
                        <p>Belum ada file media.</p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>" class="page-link"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&type=<?php echo $type_filter; ?>" class="page-link"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<div class="modal" id="uploadModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Upload Media</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">File</label>
                <input type="file" id="file_input" name="media_file" class="form-control" accept="image/*,video/mp4" onchange="handleFileSelect(this)">
            </div>
            <div class="form-group">
                <label class="form-label">Judul (opsional)</label>
                <input type="text" name="media_title" class="form-control" placeholder="Nama file akan digunakan jika kosong">
            </div>
            <div class="form-group">
                <label class="form-label">Alt Text (untuk SEO)</label>
                <input type="text" name="alt_text" class="form-control" placeholder="Deskripsi gambar untuk SEO">
            </div>
            <div class="form-group">
                <div id="preview" style="max-width:100%; margin-top:1rem;"></div>
            </div>
            <button type="submit" class="btn-primary" style="width:100%;"><i class="fas fa-upload"></i> Upload File</button>
        </form>
    </div>
</div>

<div class="modal" id="viewModal">
    <div class="modal-content" style="max-width:800px;">
        <div class="modal-header">
            <h3 class="modal-title">Detail Media</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div id="viewContent"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- 1. LOGIKA MODE GELAP (SINKRONISASI) ---
        const body = document.body;
        const toggleBtn = document.getElementById('pageThemeToggle'); // Tombol floating baru
        const toggleIcon = toggleBtn.querySelector('i');

        // Cek Local Storage saat Load
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            body.classList.add('dark-mode');
            toggleIcon.className = 'fas fa-sun'; // Ubah icon jadi matahari
        }

        // Event Listener untuk Tombol Floating di Halaman Ini
        toggleBtn.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');

            // Simpan preferensi
            localStorage.setItem('theme', isDark ? 'dark' : 'light');

            // Ubah icon
            toggleIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        });

        // (Opsional) Pantau jika header mengubah class di body
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.attributeName === "class") {
                    const isDark = body.classList.contains('dark-mode');
                    toggleIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
                }
            });
        });
        observer.observe(body, {
            attributes: true
        });


        // --- 2. LOGIKA DRAG & DROP & UPLOAD ---
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('file_input');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.remove('dragover');
            }, false);
        });

        dropZone.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect(fileInput);
            }
        }, false);
    });

    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const preview = document.getElementById('preview');
            document.getElementById('uploadModal').classList.add('active');

            const reader = new FileReader();
            reader.onload = function(e) {
                if (file.type.startsWith('image/')) {
                    preview.innerHTML = `<img src="${e.target.result}" style="max-width:100%; border-radius:8px;">`;
                } else if (file.type.startsWith('video/')) {
                    preview.innerHTML = `<video src="${e.target.result}" controls style="max-width:100%; border-radius:8px;"></video>`;
                }
            };
            reader.readAsDataURL(file);
        }
    }

    function closeModal() {
        document.getElementById('uploadModal').classList.remove('active');
        document.getElementById('file_input').value = '';
        document.getElementById('preview').innerHTML = '';
    }

    function copyUrl(path) {
        const cleanPath = path.replace(/^\.\.\//, '');
        const url = window.location.origin + '/' + cleanPath;
        navigator.clipboard.writeText(url).then(() => {
            alert('URL berhasil dicopy: ' + url);
        });
    }

    function viewMedia(id) {
        // Placeholder view media
    }

    // Tutup modal saat klik luar
    window.onclick = function(event) {
        const modal = document.getElementById('uploadModal');
        if (event.target == modal) {
            closeModal();
        }
    }
</script>

<?php require_once '../partials/footer.php'; ?>