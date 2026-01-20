<?php
// admin/dashboard.php
require_once '../config.php';

// Cek login dan role admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: ../login_admin.php');
    exit;
}

// Dapatkan data user
$user = getCurrentUser();

// Koneksi database
$db = getDB();

// Ambil statistik
$stats = [];

// Total Artikel
$stmt = $db->query('SELECT COUNT(*) as total FROM articles');
$stats['total_articles'] = $stmt->fetch()['total'];

// Total Users
$stmt = $db->query('SELECT COUNT(*) as total FROM users');
$stats['total_users'] = $stmt->fetch()['total'];

// Total Categories
$stmt = $db->query('SELECT COUNT(*) as total FROM categories');
$stats['total_categories'] = $stmt->fetch()['total'];

// Total Comments
$stmt = $db->query('SELECT COUNT(*) as total FROM comments');
$stats['total_comments'] = $stmt->fetch()['total'];

// Artikel paling populer (views)
$stmt = $db->prepare('SELECT id, title, views, created_at FROM articles ORDER BY views DESC LIMIT 5');
$stmt->execute();
$popular_articles = $stmt->fetchAll();

// Users terbaru
$stmt = $db->prepare('SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5');
$stmt->execute();
$recent_users = $stmt->fetchAll();

// Kategori dengan artikel terbanyak
$stmt = $db->prepare('SELECT c.id, c.name, c.slug, COUNT(a.id) as article_count 
                      FROM categories c 
                      LEFT JOIN articles a ON c.id = a.category_id 
                      GROUP BY c.id 
                      ORDER BY article_count DESC 
                      LIMIT 5');
$stmt->execute();
$top_categories = $stmt->fetchAll();

// Recent activities
$stmt = $db->prepare('SELECT * FROM admin_logs ORDER BY created_at DESC LIMIT 10');
$stmt->execute();
$recent_activities = $stmt->fetchAll();

$pageTitle = 'Admin Dashboard';
$pageDescription = 'Administrator control panel';
require_once '../partials/header.php';
?>

<style>
    /* 1. ROOT VARIABLES */
    :root {
        /* Warna Identitas (Merah) */
        --dash-primary: #dc2626;
        --dash-primary-dark: #991b1b;
        --dash-accent: #fee2e2;

        /* Light Mode Defaults */
        --dash-bg: #f8fafc;
        --dash-surface: #ffffff;
        --dash-text: #1e293b;
        --dash-text-muted: #64748b;
        --dash-border: #e2e8f0;
        --dash-sidebar: #ffffff;

        /* Layout */
        --dash-radius: 16px;
        --dash-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    /* 2. GLOBAL RESET */
    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background-color: var(--dash-bg);
        color: var(--dash-text);
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        /* Mencegah scroll horizontal di HP */
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* 3. DARK MODE OVERRIDES (WAJIB JALAN) */
    /* Menggunakan selector body.dark-mode (sesuai header.php) */
    body.dark-mode,
    body.dark-theme,
    [data-bs-theme="dark"] body {
        --dash-bg: #0a0a0a;
        /* Hitam Pekat */
        --dash-surface: #171717;
        /* Abu Gelap */
        --dash-text: #f1f5f9;
        /* Putih */
        --dash-text-muted: #9ca3af;
        --dash-border: #262626;
        /* Border Gelap */
        --dash-sidebar: #0f0f0f;
        background-color: var(--dash-bg) !important;
        color: var(--dash-text) !important;
    }

    /* Paksa elemen-elemen ini berubah warna saat dark mode aktif */
    body.dark-mode .admin-sidebar,
    body.dark-mode .stat-box,
    body.dark-mode .panel-card,
    body.dark-mode .welcome-card,
    body.dark-mode .modern-table th,
    body.dark-mode .modern-table td {
        background-color: var(--dash-surface);
        border-color: var(--dash-border);
        color: var(--dash-text);
    }

    body.dark-mode .stat-icon-wrap {
        background-color: rgba(220, 38, 38, 0.2);
        /* Merah transparan di dark mode */
    }

    /* 4. LAYOUT WRAPPER */
    .dashboard-wrapper {
        display: flex;
        min-height: calc(100vh - 80px);
        width: 100%;
    }

    /* 5. SIDEBAR (Kiri) */
    .admin-sidebar {
        width: 260px;
        background: var(--dash-sidebar);
        border-right: 1px solid var(--dash-border);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        /* Agar tidak mengecil */
        height: calc(100vh - 80px);
        position: sticky;
        top: 80px;
        /* Sesuaikan tinggi header */
        overflow-y: auto;
        transition: transform 0.3s ease;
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

    /* 6. MAIN CONTENT (Kanan) */
    .admin-main {
        flex: 1;
        padding: 2rem;
        width: 100%;
        /* Pastikan full width */
        min-width: 0;
        /* Fix untuk grid overflow */
    }

    /* 7. CARDS & STATS */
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

    /* Grid Statistik Responsif */
    .stats-grid-wrapper {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
    }

    .stat-lbl {
        color: var(--dash-text-muted);
        font-size: 0.9rem;
        font-weight: 600;
    }

    /* 8. PANELS & TABLES */
    .dashboard-panels {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1.5rem;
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

    /* Tabel Responsif */
    .table-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .modern-table {
        width: 100%;
        border-collapse: collapse;
        white-space: nowrap;
    }

    .modern-table th {
        text-align: left;
        padding: 1rem;
        font-size: 0.8rem;
        text-transform: uppercase;
        color: var(--dash-text-muted);
        background: rgba(0, 0, 0, 0.02);
    }

    .modern-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--dash-border);
        font-size: 0.9rem;
    }

    .modern-table tr:hover td {
        background: rgba(220, 38, 38, 0.03);
    }

    /* Buttons */
    .btn-act {
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 0.8rem;
        font-weight: 600;
        border: 1px solid var(--dash-border);
        color: var(--dash-text-muted);
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .btn-act:hover {
        color: var(--dash-primary);
        border-color: var(--dash-primary);
    }

    /* 9. MEDIA QUERIES (RESPONSIVE FIX) */

    /* Tablet & Mobile (di bawah 1024px) */
    @media (max-width: 1024px) {
        .dashboard-panels {
            grid-template-columns: 1fr;
        }
    }

    /* Mobile (di bawah 768px) */
    @media (max-width: 768px) {
        .dashboard-wrapper {
            flex-direction: column;
            /* Stack vertikal */
        }

        .admin-sidebar {
            width: 100%;
            height: auto;
            position: relative;
            top: 0;
            border-right: none;
            border-bottom: 1px solid var(--dash-border);
            padding: 1rem;
            display: none;
            /* Sembunyikan default, buka via JS */
        }

        /* Tampilkan sidebar jika ada class active (untuk toggle) */
        .admin-sidebar.active {
            display: flex;
        }

        .admin-main {
            padding: 1rem;
        }

        .stats-grid-wrapper {
            grid-template-columns: 1fr;
            /* 1 kolom di HP */
        }

        .welcome-title {
            font-size: 1.5rem;
        }

        /* Tombol Toggle Sidebar Mobile */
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

    /* Desktop: Sembunyikan tombol toggle sidebar */
    @media (min-width: 769px) {
        .sidebar-toggle-btn {
            display: none;
        }

        .admin-sidebar {
            display: flex !important;
        }
    }
</style>

<div class="admin-container">

    <button class="sidebar-toggle-btn" onclick="document.querySelector('.admin-sidebar').classList.toggle('active')">
        <i class="fas fa-bars"></i> Menu Admin
    </button>

    <div class="dashboard-wrapper">

        <aside class="admin-sidebar">
            <div style="text-align:center; margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid var(--dash-border);">
                <div style="width:60px; height:60px; background:var(--dash-primary); border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center; color:white; font-size:1.5rem;">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div style="font-weight:700;"><?php echo htmlspecialchars($user['username']); ?></div>
            </div>

            <div class="sidebar-label">MENU UTAMA</div>
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-home"></i> Dashboard
            </a>

            <div class="sidebar-label">KONTEN</div>
            <a href="articles_add.php" class="nav-item">
                <i class="fas fa-plus-circle"></i> Tulis Artikel
            </a>
            <a href="media.php" class="nav-item">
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
                <h1 class="welcome-title">Admin Dashboard</h1>
                <p class="welcome-text">Selamat datang, <strong><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></strong>. Sistem berjalan dengan baik.</p>
            </div>

            <div class="stats-grid-wrapper">
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-val"><?php echo $stats['total_articles']; ?></div>
                    <div class="stat-lbl">Artikel</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-users"></i></div>
                    <div class="stat-val"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-lbl">Pengguna</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-comments"></i></div>
                    <div class="stat-val"><?php echo $stats['total_comments']; ?></div>
                    <div class="stat-lbl">Komentar</div>
                </div>
                <div class="stat-box">
                    <div class="stat-icon-wrap"><i class="fas fa-layer-group"></i></div>
                    <div class="stat-val"><?php echo $stats['total_categories']; ?></div>
                    <div class="stat-lbl">Kategori</div>
                </div>
            </div>

            <div class="dashboard-panels">

                <div class="panel-card">
                    <div class="panel-head">
                        <span><i class="fas fa-fire me-2"></i> Artikel Populer</span>
                        <a href="articles_list.php" class="btn-act">Lihat Semua</a>
                    </div>
                    <div class="table-scroll">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Views</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($popular_articles): ?>
                                    <?php foreach ($popular_articles as $article): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars(substr($article['title'], 0, 30)) . '...'; ?></strong></td>
                                            <td><span style="background:rgba(220,38,38,0.1); color:#dc2626; padding:2px 8px; border-radius:4px; font-weight:bold; font-size:0.8rem;"><?php echo $article['views']; ?></span></td>
                                            <td><?php echo date('d M', strtotime($article['created_at'])); ?></td>
                                            <td><a href="articles_edit.php?id=<?php echo $article['id']; ?>" style="color:#64748b;"><i class="fas fa-edit"></i></a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center p-3">Tidak ada data.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel-card">
                    <div class="panel-head">
                        <span><i class="fas fa-history me-2"></i> Log Aktivitas</span>
                    </div>
                    <div style="padding:0;">
                        <?php if ($recent_activities): ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div style="padding:1rem; border-bottom:1px solid var(--dash-border); display:flex; align-items:center; gap:10px;">
                                    <div style="width:8px; height:8px; border-radius:50%; background:var(--dash-primary);"></div>
                                    <div>
                                        <div style="font-size:0.9rem; font-weight:500;"><?php echo htmlspecialchars($activity['action']); ?></div>
                                        <div style="font-size:0.75rem; color:var(--dash-text-muted);"><?php echo date('d M H:i', strtotime($activity['created_at'])); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="padding:1.5rem; text-align:center;">Belum ada aktivitas.</div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <div class="panel-card">
                <div class="panel-head">
                    <span><i class="fas fa-user-plus me-2"></i> User Terbaru</span>
                    <a href="users.php" class="btn-act">Kelola</a>
                </div>
                <div class="table-scroll">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_users): ?>
                                <?php foreach ($recent_users as $u): ?>
                                    <tr>
                                        <td style="font-weight:600;">
                                            <i class="fas fa-user-circle me-2" style="color:var(--dash-primary);"></i>
                                            <?php echo htmlspecialchars($u['username']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><span style="text-transform:uppercase; font-size:0.75rem; font-weight:bold;"><?php echo $u['role']; ?></span></td>
                                        <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
    // Pastikan card mengikuti perubahan class body
    document.addEventListener('DOMContentLoaded', function() {
        // Cek mode saat load
        if (document.body.classList.contains('dark-mode')) {
            // Logic tambahan jika perlu
        }
    });
</script>

<?php require_once '../partials/footer.php'; ?>