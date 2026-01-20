<?php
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
        $pass = "Fauzandestro123"; // Sesuaikan password database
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

// --- 3. LOGIKA UPDATE SETTINGS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    // Loop semua data yang di-post
    foreach ($_POST as $key => $value) {
        if ($key === 'save_settings') continue; // Skip tombol submit

        // Bersihkan input
        $key = mysqli_real_escape_string($conn, $key);
        $value = mysqli_real_escape_string($conn, $value);

        // Update query berdasarkan setting_key
        $query = "UPDATE settings SET setting_value = '$value' WHERE setting_key = '$key'";
        mysqli_query($conn, $query);
    }

    $sukses = "Pengaturan berhasil diperbarui!";
    // Refresh halaman agar data terbaru muncul
    echo "<meta http-equiv='refresh' content='1;url=settings.php'>";
}

// --- 4. AMBIL SEMUA SETTINGS KE ARRAY ---
$settings = [];
$result = mysqli_query($conn, "SELECT * FROM settings");
while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Helper function untuk mengambil value dengan aman
function get_setting($key, $default = '')
{
    global $settings;
    return isset($settings[$key]) ? $settings[$key] : $default;
}

// --- 5. TAMPILAN HTML ---
$pageTitle = 'Pengaturan Website';
require_once '../partials/header.php';
?>

<style>
    /* === SYSTEM COLORS (MATCHING COMMENTS.PHP) === */
    :root {
        --set-primary: #dc2626;
        --set-bg: #f8fafc;
        --set-surface: #ffffff;
        --set-text: #1e293b;
        --set-text-muted: #64748b;
        --set-border: #e2e8f0;
        --set-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --set-input-bg: #ffffff;
    }

    /* === DARK MODE === */
    [data-theme="dark"],
    body.dark-mode,
    body.dark {
        --set-bg: #0f172a;
        --set-surface: #1e293b;
        --set-text: #f1f5f9;
        --set-text-muted: #94a3b8;
        --set-border: #334155;
        --set-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
        --set-input-bg: #0f172a;
    }

    /* === LAYOUT === */
    .admin-container {
        background-color: var(--set-bg);
        color: var(--set-text);
        min-height: calc(100vh - 70px);
        padding-bottom: 3rem;
        transition: background-color 0.3s ease;
    }

    .admin-main {
        max-width: 1000px;
        margin: 0 auto;
        padding: 2rem 1.5rem;
    }

    /* HEADER CARD */
    .header-card {
        background: linear-gradient(135deg, var(--set-primary), #991b1b);
        color: white;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
    }

    .header-card h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 800;
    }

    .header-card p {
        margin: 0.5rem 0 0;
        opacity: 0.9;
    }

    /* FORM GRID */
    .settings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
        gap: 1.5rem;
    }

    /* CARD COMPONENT */
    .setting-card {
        background: var(--set-surface);
        border: 1px solid var(--set-border);
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: var(--set-shadow);
        transition: 0.3s;
    }

    .card-header {
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--set-border);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .card-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--set-text);
        margin: 0;
    }

    .card-icon {
        color: var(--set-primary);
        font-size: 1.2rem;
    }

    /* FORM ELEMENTS */
    .form-group {
        margin-bottom: 1.25rem;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--set-text);
    }

    .form-text {
        font-size: 0.8rem;
        color: var(--set-text-muted);
        margin-top: 0.25rem;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--set-border);
        border-radius: 8px;
        background-color: var(--set-input-bg);
        color: var(--set-text);
        font-size: 0.95rem;
        transition: all 0.2s;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--set-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    /* BUTTONS */
    .btn-save {
        background: var(--set-primary);
        color: white;
        border: none;
        padding: 1rem 2rem;
        border-radius: 8px;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: 0 4px 6px rgba(220, 38, 38, 0.2);
    }

    .btn-save:hover {
        background: #b91c1c;
        transform: translateY(-2px);
    }

    .sticky-actions {
        position: sticky;
        bottom: 20px;
        z-index: 100;
        display: flex;
        justify-content: flex-end;
        margin-top: 2rem;
    }

    /* ALERTS */
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
    }

    [data-theme="dark"] .alert {
        background: rgba(22, 101, 52, 0.2);
        border-color: rgba(22, 163, 74, 0.3);
        color: #4ade80;
    }

    @media (max-width: 768px) {
        .settings-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="admin-container">
    <main class="admin-main">

        <div class="header-card">
            <h1><i class="fas fa-cog"></i> Pengaturan Website</h1>
            <p>Konfigurasi global untuk situs Wakanda Blog Anda.</p>
        </div>

        <?php if (isset($sukses)): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i> <?php echo $sukses; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">

            <div class="settings-grid">

                <div class="setting-card">
                    <div class="card-header">
                        <i class="fas fa-globe card-icon"></i>
                        <h2 class="card-title">Informasi Umum</h2>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama Website</label>
                        <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars(get_setting('site_name')) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi Singkat</label>
                        <textarea name="site_description" class="form-control" rows="3"><?= htmlspecialchars(get_setting('site_description')) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">URL Website</label>
                        <input type="text" name="site_url" class="form-control" value="<?= htmlspecialchars(get_setting('site_url')) ?>">
                        <div class="form-text">Contoh: http://localhost/wakanda</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Admin Email</label>
                        <input type="email" name="admin_email" class="form-control" value="<?= htmlspecialchars(get_setting('admin_email')) ?>">
                    </div>
                </div>

                <div class="setting-card">
                    <div class="card-header">
                        <i class="fas fa-desktop card-icon"></i>
                        <h2 class="card-title">Tampilan & Sistem</h2>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Postingan Per Halaman</label>
                        <input type="number" name="posts_per_page" class="form-control" value="<?= htmlspecialchars(get_setting('posts_per_page')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Izinkan Komentar?</label>
                        <select name="comments_enabled" class="form-control">
                            <option value="true" <?= get_setting('comments_enabled') == 'true' ? 'selected' : '' ?>>Ya, Izinkan</option>
                            <option value="false" <?= get_setting('comments_enabled') == 'false' ? 'selected' : '' ?>>Tidak</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Izinkan Registrasi User?</label>
                        <select name="registration_enabled" class="form-control">
                            <option value="true" <?= get_setting('registration_enabled') == 'true' ? 'selected' : '' ?>>Ya, Izinkan</option>
                            <option value="false" <?= get_setting('registration_enabled') == 'false' ? 'selected' : '' ?>>Tidak</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mode Maintenance</label>
                        <select name="maintenance_mode" class="form-control" style="border-color: var(--set-primary);">
                            <option value="false" <?= get_setting('maintenance_mode') == 'false' ? 'selected' : '' ?>>Website Aktif</option>
                            <option value="true" <?= get_setting('maintenance_mode') == 'true' ? 'selected' : '' ?>>Sedang Maintenance</option>
                        </select>
                        <div class="form-text">Jika aktif, hanya admin yang bisa mengakses website.</div>
                    </div>
                </div>

                <div class="setting-card">
                    <div class="card-header">
                        <i class="fas fa-search card-icon"></i>
                        <h2 class="card-title">SEO (Search Engine Optimization)</h2>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Title Default</label>
                        <input type="text" name="meta_title" class="form-control" value="<?= htmlspecialchars(get_setting('meta_title')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Keywords</label>
                        <textarea name="meta_keywords" class="form-control" rows="2"><?= htmlspecialchars(get_setting('meta_keywords')) ?></textarea>
                        <div class="form-text">Pisahkan dengan koma. Contoh: blog, teknologi, koding</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Meta Description Default</label>
                        <textarea name="meta_description" class="form-control" rows="3"><?= htmlspecialchars(get_setting('meta_description')) ?></textarea>
                    </div>
                </div>

                <div class="setting-card">
                    <div class="card-header">
                        <i class="fas fa-share-alt card-icon"></i>
                        <h2 class="card-title">Sosial Media</h2>
                    </div>

                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-facebook"></i> Facebook URL</label>
                        <input type="text" name="social_facebook" class="form-control" value="<?= htmlspecialchars(get_setting('social_facebook')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-twitter"></i> Twitter / X URL</label>
                        <input type="text" name="social_twitter" class="form-control" value="<?= htmlspecialchars(get_setting('social_twitter')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-instagram"></i> Instagram URL</label>
                        <input type="text" name="social_instagram" class="form-control" value="<?= htmlspecialchars(get_setting('social_instagram')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label"><i class="fab fa-youtube"></i> YouTube URL</label>
                        <input type="text" name="social_youtube" class="form-control" value="<?= htmlspecialchars(get_setting('social_youtube')) ?>">
                    </div>
                </div>

            </div>
            <div class="sticky-actions">
                <button type="submit" name="save_settings" class="btn-save">
                    <i class="fas fa-save"></i> Simpan Semua Pengaturan
                </button>
            </div>

        </form>

    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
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
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.attributeName === "class") syncTheme();
            });
        });
        observer.observe(document.body, {
            attributes: true
        });
    });
</script>

<?php require_once '../partials/footer.php'; ?>