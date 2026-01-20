<?php
// FILE: admin/users.php

// 1. CONFIG & SECURITY
require_once '../config.php';

// Cek Login & Admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
    header("Location: ../index.php");
    exit;
}

$db = getDB();

// Init CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function formatTanggalIndo($date)
{
    return date('d M Y H:i', strtotime($date));
}

// 2. LOGIC REQUEST (POST)
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errorMsg = "Token keamanan tidak valid.";
    } else {
        $action = $_POST['action'] ?? '';
        $target_user_id = (int)($_POST['user_id'] ?? 0);
        $current_role = $_SESSION['role'];
        $current_user_id = $_SESSION['user_id'];

        $stmtCheck = $db->prepare("SELECT id, username, role FROM users WHERE id = ?");
        $stmtCheck->execute([$target_user_id]);
        $target_user = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$target_user) {
            $errorMsg = "Pengguna tidak ditemukan.";
        } elseif ($target_user_id === $current_user_id) {
            $errorMsg = "Anda tidak dapat mengubah akun Anda sendiri di halaman ini.";
        } else {
            // Hapus User
            if ($action === 'delete_user') {
                $is_allowed = false;
                if ($current_role === 'super_admin') $is_allowed = true;
                elseif ($current_role === 'admin' && !in_array($target_user['role'], ['super_admin', 'admin'])) $is_allowed = true;
                else $errorMsg = "Admin tidak dapat menghapus sesama Admin.";

                if ($is_allowed) {
                    try {
                        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$target_user_id]);
                        $successMsg = "Pengguna <strong>{$target_user['username']}</strong> berhasil dihapus.";
                    } catch (Exception $e) {
                        $errorMsg = "Gagal menghapus: " . $e->getMessage();
                    }
                }
            }
            // Ubah Role
            elseif ($action === 'edit_role') {
                $new_role = $_POST['role'] ?? '';
                if (in_array($new_role, ['quest', 'user', 'admin', 'super_admin'])) {
                    $is_allowed = false;
                    if ($current_role === 'super_admin') $is_allowed = true;
                    elseif ($current_role === 'admin' && $target_user['role'] !== 'super_admin' && $new_role !== 'super_admin') $is_allowed = true;
                    else $errorMsg = "Anda tidak memiliki akses untuk level Super Admin.";

                    if ($is_allowed) {
                        try {
                            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
                            $stmt->execute([$new_role, $target_user_id]);
                            $successMsg = "Role <strong>{$target_user['username']}</strong> diubah menjadi " . strtoupper($new_role);
                        } catch (Exception $e) {
                            $errorMsg = "Gagal mengubah role: " . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

// 3. AMBIL DATA
$sql = "SELECT u.id, u.username, u.full_name, u.email, u.role, u.is_active, u.last_login, u.created_at,
        (SELECT COUNT(*) FROM articles WHERE author_id = u.id) as article_count 
        FROM users u ORDER BY u.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. HEADER FIX
$pageTitle = 'Kelola Pengguna';
ob_start();
require_once '../partials/header.php';
$headerHTML = ob_get_clean();
$headerHTML = str_replace(['href="css/', 'src="js/', 'src="uploads/', 'href="index.php"'], ['href="../css/', 'src="../js/', 'src="../uploads/', 'href="../index.php"'], $headerHTML);
echo $headerHTML;
?>

<style>
    /* --- VARIABEL GLOBAL & LIGHT MODE (DEFAULT) --- */
    :root {
        /* Warna Utama: Merah Professional */
        --primary: #d60000;
        /* Merah Youtube/Netflix */
        --primary-hover: #b30000;
        /* Merah Gelap untuk Hover */
        --primary-light: rgba(214, 0, 0, 0.1);

        /* Warna Status */
        --success: #10b981;
        --danger: #ef4444;

        /* Background & Text (Light Mode: Putih Bersih) */
        --bg-body: #ffffff;
        --bg-card: #f8f9fa;
        /* Abu sangat muda untuk kartu */
        --bg-input: #ffffff;
        --border-color: #e5e7eb;

        /* Typography */
        --text-main: #000000;
        /* Hitam Pekat */
        --text-muted: #6b7280;
        /* Abu Tua */
        --text-invert: #ffffff;
        /* Putih untuk teks di atas background merah */

        /* Radius */
        --radius-lg: 12px;
        --radius-md: 8px;
    }

    /* --- DARK MODE (HITAM PEKAT - MERAH) --- */
    body.dark-mode {
        /* Background Hitam */
        --bg-body: #000000;
        /* Hitam Murni */
        --bg-card: #121212;
        /* Hitam sedikit terang agar kartu terlihat */
        --bg-input: #1a1a1a;
        --border-color: #333333;

        /* Warna Utama tetap Merah (sedikit lebih terang agar kontras di hitam) */
        --primary: #ff0000;
        --primary-hover: #cc0000;
        --primary-light: rgba(255, 0, 0, 0.2);

        /* Typography */
        --text-main: #ffffff;
        /* Teks Putih */
        --text-muted: #a1a1aa;
        /* Abu Terang */
        --text-invert: #ffffff;
    }

    /* --- BASE STYLES --- */
    body {
        background-color: var(--bg-body);
        color: var(--text-main);
        font-family: 'Inter', sans-serif;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    h1,
    h2,
    h3,
    h4,
    strong,
    b {
        color: var(--text-main);
    }

    .dashboard-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        /* Shadow sedikit lebih kuat */
        overflow: hidden;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    /* --- TABLE STYLES --- */
    .modern-table {
        width: 100%;
        border-collapse: collapse;
    }

    .modern-table th {
        background: var(--primary);
        /* Header Tabel Merah */
        color: var(--text-invert);
        /* Teks Putih */
        padding: 1rem;
        text-align: left;
        font-size: 0.75rem;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.05em;
    }

    .modern-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        vertical-align: middle;
        color: var(--text-main);
    }

    .modern-table tr:hover td {
        background-color: var(--primary-light);
        /* Efek hover merah transparan */
    }

    .modern-table tr:last-child td {
        border-bottom: none;
    }

    /* --- USER AVATAR --- */
    .user-cell {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-avatar-small {
        width: 40px;
        height: 40px;
        background: var(--primary);
        /* Avatar Merah */
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.9rem;
        box-shadow: 0 0 10px rgba(214, 0, 0, 0.3);
    }

    .user-info-text {
        display: flex;
        flex-direction: column;
    }

    .user-email {
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    /* --- FORM ELEMENTS --- */
    .role-select {
        padding: 0.4rem 2rem 0.4rem 0.8rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        font-size: 0.85rem;
        cursor: pointer;
        background-color: var(--bg-input);
        color: var(--text-main);
        /* Custom Arrow Styling */
        appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='%23d60000' stroke='%23d60000' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 0.5rem center;
        background-size: 10px;
    }

    .role-select:focus {
        outline: 2px solid var(--primary);
        border-color: transparent;
    }

    /* --- BUTTONS --- */
    .btn-icon-danger {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--primary);
        background: transparent;
        color: var(--primary);
        border-radius: 6px;
        cursor: pointer;
        transition: 0.2s;
    }

    .btn-icon-danger:hover {
        background: var(--primary);
        color: white;
        box-shadow: 0 0 8px var(--primary);
    }

    .badge-count {
        background: var(--primary);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
    }

    /* --- ALERTS --- */
    .alert {
        padding: 1rem;
        border-radius: var(--radius-md);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .alert-success {
        background: #064e3b;
        color: #6ee7b7;
        border: 1px solid #065f46;
    }

    /* Dark Green for better contrast in dark mode */
    body:not(.dark-mode) .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    /* Light Green for light mode */

    .alert-danger {
        background: rgba(239, 68, 68, 0.2);
        color: #ef4444;
        border: 1px solid #ef4444;
    }

    /* --- TOGGLE BUTTON (FLOATING) --- */
    .theme-toggle-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--primary);
        color: white;
        border: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        z-index: 9999;
        transition: transform 0.3s;
    }

    .theme-toggle-btn:hover {
        transform: scale(1.1);
    }
</style>

<main class="container my-5" style="max-width: 1200px; margin: 0 auto; padding: 2rem 1rem;">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 1.8rem; font-weight: 700; margin-bottom: 0.2rem; border-left: 5px solid var(--primary); padding-left: 15px;">Kelola Pengguna</h1>
            <p style="color: var(--text-muted); margin: 0; padding-left: 20px;">Manajemen akun dan hak akses pengguna</p>
        </div>
        <div>
            <span class="badge-count">Total: <?php echo count($users); ?></span>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $successMsg; ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $errorMsg; ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-card">
        <div style="overflow-x: auto;">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th width="50">ID</th>
                        <th>Profil Pengguna</th>
                        <th>Role (Hak Akses)</th>
                        <th>Status Artikel</th>
                        <th>Bergabung</th>
                        <th>Login Terakhir</th>
                        <th class="text-center" width="80">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                <i class="fas fa-users" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                                Tidak ada data pengguna.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td style="color: var(--text-muted);">#<?php echo $user['id']; ?></td>

                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-small">
                                            <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                        </div>
                                        <div class="user-info-text">
                                            <span style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></span>
                                            <span class="user-email"><?php echo htmlspecialchars($user['email']); ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <form method="POST" action="" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="edit_role">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">

                                        <?php
                                        $disabled = '';
                                        if ($user['id'] == $_SESSION['user_id']) $disabled = 'disabled';
                                        if ($_SESSION['role'] == 'admin' && $user['role'] == 'super_admin') $disabled = 'disabled';
                                        ?>

                                        <select name="role" onchange="this.form.submit()" class="role-select" <?php echo $disabled; ?>
                                            style="<?php echo ($user['role'] == 'admin' || $user['role'] == 'super_admin') ? 'font-weight:bold; color:var(--primary);' : ''; ?>">
                                            <option value="quest" <?php echo $user['role'] === 'quest' ? 'selected' : ''; ?>>Quest</option>
                                            <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                                <option value="super_admin" <?php echo $user['role'] === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                            <?php endif; ?>
                                        </select>
                                    </form>
                                </td>

                                <td>
                                    <span style="font-size: 0.9rem;">
                                        <i class="far fa-newspaper" style="color:var(--text-muted)"></i>
                                        <b><?php echo $user['article_count']; ?></b> Artikel
                                    </span>
                                </td>

                                <td style="font-size: 0.85rem; color: var(--text-muted);">
                                    <?php echo formatTanggalIndo($user['created_at']); ?>
                                </td>

                                <td style="font-size: 0.85rem;">
                                    <?php if ($user['last_login']): ?>
                                        <span style="color: var(--success);"><i class="fas fa-check-circle"></i> <?php echo formatTanggalIndo($user['last_login']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Belum Login</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus permanen pengguna ini?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">

                                            <?php
                                            $canDelete = true;
                                            if ($_SESSION['role'] == 'admin' && ($user['role'] == 'admin' || $user['role'] == 'super_admin')) $canDelete = false;
                                            ?>

                                            <?php if ($canDelete): ?>
                                                <button type="submit" class="btn-icon-danger" title="Hapus">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn-icon-danger" style="opacity:0.3; cursor:not-allowed; border-color:var(--text-muted); color:var(--text-muted);">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="padding: 1rem; border-top: 1px solid var(--border-color); background: var(--bg-card); font-size: 0.85rem; color: var(--text-muted);">
            Menampilkan <?php echo count($users); ?> pengguna terdaftar.
        </div>
    </div>
</main>

<button class="theme-toggle-btn" onclick="toggleTheme()" title="Ganti Mode Light/Dark">
    <i class="fas fa-adjust"></i>
</button>

<script>
    // Fungsi Simple Toggle Class Body
    function toggleTheme() {
        document.body.classList.toggle('dark-mode');
        // Simpan preferensi di localStorage agar tidak reset saat reload
        if (document.body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark');
        } else {
            localStorage.setItem('theme', 'light');
        }
    }

    // Cek preferensi saat loading
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
</script>

<?php
ob_start();
require_once '../partials/footer.php';
$footerHTML = ob_get_clean();
$footerHTML = str_replace('src="js/', 'src="../js/', $footerHTML);
echo $footerHTML;
?>