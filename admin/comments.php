<?php
// FILE: admin/comments.php

// --- 1. CONFIG & DATABASE ---
$config_path = '../config.php';
if (file_exists($config_path)) {
    include $config_path;
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Koneksi Manual (Fallback)
if (!isset($conn) || !$conn) {
    if (isset($koneksi) && $koneksi) {
        $conn = $koneksi;
    } else {
        $host = "localhost";
        $user = "root";
        $pass = "Fauzandestro123"; // Sesuaikan
        $db   = "wakanda_blog";
        $conn = mysqli_connect($host, $user, $pass, $db);
        if (!$conn) die("Koneksi Gagal: " . mysqli_connect_error());
    }
}

// --- 2. CEK AKSES ADMIN ---
if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin')) {
    header("Location: ../login.php");
    exit();
}

// --- 3. LOGIKA TOGGLE AUTO-APPROVE (SAFE UPDATE) ---
// PERBAIKAN: Inisialisasi variabel $autoApprove di awal
$autoApprove = '0'; // Default value

// Handle jika tombol diklik
if (isset($_GET['toggle_auto_approve'])) { // PERBAIKAN: Sesuaikan dengan JavaScript
    $newVal = $_GET['toggle_auto_approve'] == '1' ? '1' : '0';

    // Cek apakah key sudah ada di DB
    $check = mysqli_query($conn, "SELECT id FROM settings WHERE setting_key = 'comment_auto_approve'");

    if (mysqli_num_rows($check) > 0) {
        // UPDATE jika sudah ada
        $update = mysqli_query($conn, "UPDATE settings SET setting_value = '$newVal' WHERE setting_key = 'comment_auto_approve'");
        if (!$update) {
            error_log("Gagal update auto-approve setting: " . mysqli_error($conn));
        }
    } else {
        // INSERT jika belum ada
        $insert = mysqli_query($conn, "INSERT INTO settings (setting_key, setting_value, setting_type) VALUES ('comment_auto_approve', '$newVal', 'boolean')");
        if (!$insert) {
            error_log("Gagal insert auto-approve setting: " . mysqli_error($conn));
        }
    }

    // Redirect agar URL bersih
    header("Location: comments.php");
    exit();
}

// Ambil Status Saat Ini untuk ditampilkan di tombol
$getSetting = mysqli_query($conn, "SELECT setting_value FROM settings WHERE setting_key = 'comment_auto_approve'");
if ($getSetting && mysqli_num_rows($getSetting) > 0) {
    $rowSet = mysqli_fetch_assoc($getSetting);
    $autoApprove = $rowSet['setting_value'];
}

// --- 4. LOGIKA CRUD KOMENTAR ---
$current_status = isset($_GET['status']) ? $_GET['status'] : 'all';

// Approve
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $update = mysqli_query($conn, "UPDATE comments SET is_approved = 1 WHERE id = '$id'");
    if ($update) {
        header("Location: comments.php?status=$current_status");
        exit();
    }
}

// Unapprove
if (isset($_GET['unapprove'])) {
    $id = intval($_GET['unapprove']);
    $update = mysqli_query($conn, "UPDATE comments SET is_approved = 0 WHERE id = '$id'");
    if ($update) {
        header("Location: comments.php?status=$current_status");
        exit();
    }
}

// Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $del = mysqli_query($conn, "DELETE FROM comments WHERE id = '$id'");
    if ($del) {
        header("Location: comments.php?status=$current_status");
        exit();
    }
}

// --- 5. FILTER & QUERY UTAMA ---
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$where_clause = "";

if ($filter_status == 'pending') {
    $where_clause = "WHERE c.is_approved = 0";
} elseif ($filter_status == 'approved') {
    $where_clause = "WHERE c.is_approved = 1";
}

$query = "SELECT c.id AS comment_id, c.*, u.username, u.avatar, u.email, a.title as article_title, a.slug as article_slug
          FROM comments c
          LEFT JOIN users u ON c.user_id = u.id
          LEFT JOIN articles a ON c.article_id = a.id
          $where_clause
          ORDER BY c.created_at DESC";

$result = mysqli_query($conn, $query);

// Statistik
$total_all = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM comments"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM comments WHERE is_approved = 0"));
$total_approved = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM comments WHERE is_approved = 1"));

// --- 6. TAMPILAN HTML ---
$pageTitle = 'Manajemen Komentar';
require_once '../partials/header.php';
?>

<style>
    /* === SYSTEM COLORS === */
    :root {
        --dash-primary: #dc2626;
        --dash-bg: #f8fafc;
        --dash-surface: #ffffff;
        --dash-text: #1e293b;
        --dash-text-muted: #64748b;
        --dash-border: #e2e8f0;
        --dash-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --dash-success: #10b981;
        --dash-warning: #f59e0b;
    }

    /* === DARK MODE OVERRIDES === */
    [data-theme="dark"],
    body.dark-mode,
    body.dark {
        --dash-bg: #0f172a;
        --dash-surface: #1e293b;
        --dash-text: #f1f5f9;
        --dash-text-muted: #94a3b8;
        --dash-border: #334155;
        --dash-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    /* === LAYOUT UTAMA === */
    .admin-container {
        background-color: var(--dash-bg);
        color: var(--dash-text);
        min-height: calc(100vh - 70px);
        padding-bottom: 3rem;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .admin-main {
        max-width: 1000px;
        margin: 0 auto;
        padding: 2rem 1.5rem;
    }

    /* Header Banner with Toggle */
    .header-card {
        background: linear-gradient(135deg, var(--dash-primary), #991b1b);
        color: white;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-text h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 800;
    }

    .header-text p {
        margin: 0.5rem 0 0;
        opacity: 0.9;
    }

    /* TOGGLE SWITCH STYLE */
    .toggle-wrapper {
        background: rgba(255, 255, 255, 0.15);
        padding: 10px 20px;
        border-radius: 50px;
        display: flex;
        align-items: center;
        gap: 15px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .toggle-label {
        font-size: 0.9rem;
        font-weight: 600;
    }

    .switch {
        position: relative;
        display: inline-block;
        width: 48px;
        height: 24px;
    }

    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.3);
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 34px;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        -webkit-transition: .4s;
        transition: .4s;
        border-radius: 50%;
    }

    input:checked+.slider {
        background-color: #10b981;
    }

    /* Hijau saat ON */
    input:checked+.slider:before {
        -webkit-transform: translateX(24px);
        -ms-transform: translateX(24px);
        transform: translateX(24px);
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: 12px;
        padding: 1.25rem;
        text-align: center;
        transition: 0.3s;
    }

    .stat-number {
        font-size: 1.8rem;
        font-weight: 800;
        color: var(--dash-primary);
    }

    .stat-label {
        font-size: 0.85rem;
        color: var(--dash-text-muted);
        font-weight: 600;
        text-transform: uppercase;
    }

    /* Filter Tabs */
    .filter-tabs {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        overflow-x: auto;
    }

    .filter-btn {
        padding: 0.6rem 1.2rem;
        border-radius: 50px;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--dash-text-muted);
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        transition: 0.2s;
        white-space: nowrap;
    }

    .filter-btn.active {
        background: var(--dash-primary);
        color: white;
        border-color: var(--dash-primary);
    }

    /* Comment Cards */
    .comment-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .comment-card {
        background: var(--dash-surface);
        border: 1px solid var(--dash-border);
        border-radius: 12px;
        padding: 1.5rem;
        transition: 0.3s;
    }

    .comment-card.pending {
        border-left: 4px solid var(--dash-warning);
    }

    .comment-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--dash-border);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        background: var(--dash-border);
    }

    .user-details h4 {
        margin: 0;
        font-size: 0.95rem;
        color: var(--dash-text);
    }

    .user-details span {
        font-size: 0.8rem;
        color: var(--dash-text-muted);
    }

    .comment-meta {
        text-align: right;
    }

    .date-badge {
        font-size: 0.75rem;
        color: var(--dash-text-muted);
        display: block;
        margin-bottom: 0.25rem;
    }

    .status-badge {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .status-approved {
        background: rgba(16, 185, 129, 0.15);
        color: var(--dash-success);
    }

    .status-pending {
        background: rgba(245, 158, 11, 0.15);
        color: var(--dash-warning);
    }

    .comment-body {
        font-size: 0.95rem;
        line-height: 1.6;
        color: var(--dash-text);
        margin-bottom: 1rem;
        white-space: pre-wrap;
    }

    .article-ref {
        font-size: 0.85rem;
        color: var(--dash-text-muted);
        background: var(--dash-bg);
        padding: 0.5rem 0.75rem;
        border-radius: 6px;
        margin-bottom: 1rem;
        display: inline-block;
        border: 1px solid var(--dash-border);
    }

    .article-ref a {
        color: var(--dash-primary);
        text-decoration: none;
        font-weight: 600;
    }

    .comment-actions {
        display: flex;
        gap: 0.75rem;
        justify-content: flex-end;
    }

    .btn-action {
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        transition: 0.2s;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .btn-approve {
        background: var(--dash-success);
        color: white;
    }

    .btn-unapprove {
        background: transparent;
        border-color: var(--dash-warning);
        color: var(--dash-warning);
    }

    .btn-delete {
        background: transparent;
        border-color: #ef4444;
        color: #ef4444;
    }

    .btn-delete:hover {
        background: #ef4444;
        color: white;
    }

    @media (max-width: 768px) {
        .header-card {
            flex-direction: column;
            text-align: center;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .comment-header {
            flex-direction: column;
            gap: 0.75rem;
        }

        .comment-meta {
            text-align: left;
        }

        .comment-actions {
            flex-wrap: wrap;
        }

        .btn-action {
            flex: 1;
            justify-content: center;
        }
    }
</style>

<div class="admin-container">
    <main class="admin-main">

        <div class="header-card">
            <div class="header-text">
                <h1><i class="fas fa-comments"></i> Manajemen Komentar</h1>
                <p>Moderasi diskusi dan interaksi dari pembaca.</p>
            </div>

            <div class="toggle-wrapper" title="Jika aktif, komentar langsung muncul tanpa moderasi">
                <span class="toggle-label">
                    <?= $autoApprove == '1' ? 'Auto-Approve: ON' : 'Auto-Approve: OFF' ?>
                </span>
                <label class="switch">
                    <input type="checkbox" id="autoApproveToggle" <?= $autoApprove == '1' ? 'checked' : '' ?> onchange="toggleAutoApprove(this)">
                    <span class="slider"></span>
                </label>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $total_all ?></div>
                <div class="stat-label">Total Komentar</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: var(--dash-warning);"><?= $total_pending ?></div>
                <div class="stat-label">Menunggu</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: var(--dash-success);"><?= $total_approved ?></div>
                <div class="stat-label">Disetujui</div>
            </div>
        </div>

        <div class="filter-tabs">
            <a href="comments.php?status=all" class="filter-btn <?= $filter_status == 'all' ? 'active' : '' ?>">Semua</a>
            <a href="comments.php?status=pending" class="filter-btn <?= $filter_status == 'pending' ? 'active' : '' ?>">
                Pending (<?= $total_pending ?>)
            </a>
            <a href="comments.php?status=approved" class="filter-btn <?= $filter_status == 'approved' ? 'active' : '' ?>">Disetujui</a>
        </div>

        <div class="comment-list">
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)):
                    // --- NULL SAFETY ---
                    $userNameSafe = !empty($row['username']) ? $row['username'] : 'User Terhapus';
                    $userEmailSafe = !empty($row['email']) ? $row['email'] : '-';

                    // Avatar Logic
                    $avatarUrl = !empty($row['avatar'])
                        ? '../' . $row['avatar']
                        : 'https://ui-avatars.com/api/?name=' . urlencode($userNameSafe) . '&background=random';
                ?>
                    <div class="comment-card <?= $row['is_approved'] == 0 ? 'pending' : '' ?>">

                        <div class="comment-header">
                            <div class="user-info">
                                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" class="user-avatar">
                                <div class="user-details">
                                    <h4><?= htmlspecialchars($userNameSafe) ?></h4>
                                    <span><?= htmlspecialchars($userEmailSafe) ?></span>
                                </div>
                            </div>
                            <div class="comment-meta">
                                <span class="date-badge"><i class="far fa-clock"></i> <?= date('d M Y, H:i', strtotime($row['created_at'])) ?></span>
                                <?php if ($row['is_approved'] == 1): ?>
                                    <span class="status-badge status-approved"><i class="fas fa-check"></i> Approved</span>
                                <?php else: ?>
                                    <span class="status-badge status-pending"><i class="fas fa-hourglass-half"></i> Pending</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="article-ref">
                            <i class="fas fa-newspaper"></i> Artikel:
                            <a href="../article.php?slug=<?= htmlspecialchars($row['article_slug']) ?>" target="_blank">
                                <?= htmlspecialchars($row['article_title']) ?> <i class="fas fa-external-link-alt" style="font-size:0.7em;"></i>
                            </a>
                        </div>

                        <div class="comment-body">
                            <?= nl2br(htmlspecialchars($row['content'])) ?>
                        </div>

                        <div class="comment-actions">
                            <?php if ($row['is_approved'] == 0): ?>
                                <a href="comments.php?approve=<?= $row['comment_id'] ?>&status=<?= $filter_status ?>"
                                    class="btn-action btn-approve"
                                    onclick="return confirm('Setujui komentar ini?');">
                                    <i class="fas fa-check"></i> Setujui
                                </a>
                            <?php else: ?>
                                <a href="comments.php?unapprove=<?= $row['comment_id'] ?>&status=<?= $filter_status ?>"
                                    class="btn-action btn-unapprove"
                                    onclick="return confirm('Batalkan persetujuan komentar ini?');">
                                    <i class="fas fa-times"></i> Batal Setuju
                                </a>
                            <?php endif; ?>

                            <a href="comments.php?delete=<?= $row['comment_id'] ?>&status=<?= $filter_status ?>"
                                class="btn-action btn-delete"
                                onclick="return confirm('Yakin ingin MENGHAPUS komentar ini?');">
                                <i class="fas fa-trash-alt"></i> Hapus
                            </a>
                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; padding: 4rem; color: var(--dash-text-muted); background: var(--dash-surface); border-radius:12px; border:1px solid var(--dash-border);">
                    <i class="fas fa-comment-slash" style="font-size:3rem; margin-bottom:1rem; opacity:0.3;"></i>
                    <p>Tidak ada komentar ditemukan.</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto Dark Mode Sync
        function syncTheme() {
            const isDark = document.body.classList.contains('dark-mode') ||
                document.body.classList.contains('dark') ||
                localStorage.getItem('theme') === 'dark';

            if (isDark) {
                document.body.classList.add('dark-mode');
            } else {
                document.body.classList.remove('dark-mode');
            }
        }
        syncTheme();

        // Observer for Body Class Change (Realtime Header Sync)
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.attributeName === "class") {
                    syncTheme();
                }
            });
        });
        observer.observe(document.body, {
            attributes: true
        });
    });

    // Toggle Auto Approve JS
    function toggleAutoApprove(checkbox) {
        const newValue = checkbox.checked ? '1' : '0';
        // Redirect to same page with GET param to trigger PHP update
        window.location.href = 'comments.php?toggle_auto_approve=' + newValue;
    }
</script>

<?php require_once '../partials/footer.php'; ?>