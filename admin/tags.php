<?php
// --- BAGIAN KONEKSI DATABASE & CONFIG ---

// 1. Coba load file config
$config_path = '../config.php';
if (file_exists($config_path)) {
    include $config_path;
}

// 2. Cek session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 3. KONEKSI MANUAL (Force Connection)
if (!isset($conn) || !$conn) {
    if (isset($koneksi) && $koneksi) {
        $conn = $koneksi;
    } else {
        $host = "localhost";
        $user = "root";
        $pass = "Fauzandestro123";
        $db   = "wakanda_blog";

        $conn = mysqli_connect($host, $user, $pass, $db);

        if (!$conn) {
            die("Koneksi Gagal: " . mysqli_connect_error());
        }
    }
}

// Cek Login & Role
if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin')) {
    header("Location: ../login.php");
    exit();
}

// --- FUNGSI BANTUAN ---
function create_slug($string)
{
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

// --- LOGIKA CRUD (Backend Tetap) ---

// 1. Tambah Tag
if (isset($_POST['add_tag'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        $slug = create_slug($name);
        $cek = mysqli_query($conn, "SELECT * FROM tags WHERE slug = '$slug' OR name = '$name'");
        if (mysqli_num_rows($cek) == 0) {
            $query = "INSERT INTO tags (name, slug) VALUES ('$name', '$slug')";
            if (mysqli_query($conn, $query)) {
                $sukses = "Tag berhasil ditambahkan.";
            } else {
                $error = "Gagal menambah tag: " . mysqli_error($conn);
            }
        } else {
            $error = "Tag dengan nama tersebut sudah ada!";
        }
    } else {
        $error = "Nama tag tidak boleh kosong.";
    }
}

// 2. Edit Tag
if (isset($_POST['edit_tag'])) {
    $id = $_POST['id'];
    $name_baru = trim($_POST['name']);
    if (!empty($name_baru)) {
        $slug_baru = create_slug($name_baru);
        $query = "UPDATE tags SET name = '$name_baru', slug = '$slug_baru' WHERE id = '$id'";
        if (mysqli_query($conn, $query)) {
            $sukses = "Tag berhasil diperbarui.";
            echo "<meta http-equiv='refresh' content='1;url=tags.php'>";
        } else {
            $error = "Gagal memperbarui tag: " . mysqli_error($conn);
        }
    }
}

// 3. Hapus Tag
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM article_tags WHERE tag_id = '$id'");
    $query = "DELETE FROM tags WHERE id = '$id'";
    if (mysqli_query($conn, $query)) {
        $sukses = "Tag berhasil dihapus.";
    }
}

// Ambil data
$tags = mysqli_query($conn, "SELECT * FROM tags ORDER BY id DESC");

// --- START HTML ---
$pageTitle = 'Manajemen Tags';
require_once '../partials/header.php';
?>

<style>
    /* =========================================
       1. DEFINISI VARIABEL WARNA (Default Light)
       ========================================= */
    :root {
        --tag-primary: #dc2626;
        --tag-primary-hover: #b91c1c;
        --tag-bg: #f8fafc;
        --tag-surface: #ffffff;
        --tag-text: #1e293b;
        --tag-text-muted: #64748b;
        --tag-border: #e2e8f0;
        --tag-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    /* =========================================
       2. DEFINISI VARIABEL DARK MODE
       Mencakup class 'dark-mode', 'dark', atau attribute data-theme
       ========================================= */
    [data-theme="dark"],
    body.dark-mode,
    body.dark {
        --tag-bg: #0f172a;
        --tag-surface: #1e293b;
        --tag-text: #f1f5f9;
        --tag-text-muted: #94a3b8;
        --tag-border: #334155;
        --tag-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    /* =========================================
       3. STYLING UTAMA
       ========================================= */

    /* Wrapper Utama agar background full height */
    .admin-container {
        background-color: var(--tag-bg);
        color: var(--tag-text);
        min-height: calc(100vh - 70px);
        /* Sesuaikan tinggi header */
        transition: background-color 0.3s ease, color 0.3s ease;
        padding-bottom: 2rem;
    }

    .admin-main {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem 1.5rem;
        width: 100%;
    }

    /* Header Banner */
    .header-card {
        background: linear-gradient(135deg, var(--tag-primary), #991b1b);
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
        color: white;
    }

    .header-card p {
        margin: 0.5rem 0 0;
        opacity: 0.9;
        color: rgba(255, 255, 255, 0.9);
    }

    /* Layout Grid Responsive */
    .tags-layout {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 1.5rem;
        align-items: start;
    }

    @media (max-width: 992px) {
        .tags-layout {
            grid-template-columns: 1fr;
        }

        /* Di HP, Form input ada di atas tabel */
        .panel-form {
            order: 1;
        }

        .panel-table {
            order: 2;
        }
    }

    /* Panel Component (Kartu Putih/Gelap) */
    .panel-card {
        background-color: var(--tag-surface);
        border: 1px solid var(--tag-border);
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: var(--tag-shadow);
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .panel-header {
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--tag-border);
    }

    .panel-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--tag-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .panel-title i {
        color: var(--tag-primary);
    }

    /* Forms */
    .form-group {
        margin-bottom: 1.25rem;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--tag-text);
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--tag-border);
        border-radius: 8px;
        background-color: var(--tag-bg);
        color: var(--tag-text);
        font-size: 0.95rem;
        transition: all 0.2s;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--tag-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    /* Buttons */
    .btn-primary {
        width: 100%;
        padding: 0.75rem;
        background-color: var(--tag-primary);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-primary:hover {
        background-color: var(--tag-primary-hover);
        transform: translateY(-1px);
    }

    .btn-cancel {
        display: block;
        text-align: center;
        margin-top: 1rem;
        color: var(--tag-text-muted);
        text-decoration: none;
        font-size: 0.9rem;
    }

    .btn-cancel:hover {
        color: var(--tag-text);
        text-decoration: underline;
    }

    /* Table */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        border-radius: 8px;
        border: 1px solid var(--tag-border);
    }

    .modern-table {
        width: 100%;
        border-collapse: collapse;
        white-space: nowrap;
    }

    .modern-table th {
        text-align: left;
        padding: 1rem;
        background-color: var(--tag-bg);
        color: var(--tag-text-muted);
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
        border-bottom: 1px solid var(--tag-border);
    }

    .modern-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--tag-border);
        color: var(--tag-text);
        vertical-align: middle;
    }

    .modern-table tr:last-child td {
        border-bottom: none;
    }

    /* Badges & Icons */
    .slug-badge {
        display: inline-block;
        padding: 0.2rem 0.5rem;
        background-color: var(--tag-bg);
        border: 1px solid var(--tag-border);
        border-radius: 4px;
        font-size: 0.75rem;
        color: var(--tag-text-muted);
        font-family: monospace;
        margin-top: 0.25rem;
    }

    .btn-icon {
        width: 34px;
        height: 34px;
        border-radius: 6px;
        border: 1px solid var(--tag-border);
        background: transparent;
        color: var(--tag-text-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        text-decoration: none;
        margin-left: 0.25rem;
    }

    .btn-icon:hover {
        border-color: var(--tag-primary);
        color: var(--tag-primary);
        background-color: rgba(220, 38, 38, 0.05);
    }

    .btn-icon.delete:hover {
        border-color: #ef4444;
        color: #ef4444;
        background-color: rgba(239, 68, 68, 0.1);
    }

    /* Alert Styling */
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: rgba(220, 252, 231, 1);
        border: 1px solid #86efac;
        color: #166534;
    }

    .alert-danger {
        background: rgba(254, 226, 226, 1);
        border: 1px solid #fca5a5;
        color: #991b1b;
    }

    /* Override Alert for Dark Mode */
    [data-theme="dark"] .alert,
    body.dark-mode .alert {
        background: rgba(22, 101, 52, 0.2);
        border-color: rgba(22, 163, 74, 0.3);
        color: #4ade80;
    }

    [data-theme="dark"] .alert-danger,
    body.dark-mode .alert-danger {
        background: rgba(127, 29, 29, 0.2);
        border-color: rgba(220, 38, 38, 0.3);
        color: #f87171;
    }
</style>

<div class="admin-container">
    <main class="admin-main">

        <div class="header-card">
            <h1><i class="fas fa-tags"></i> Manajemen Tags</h1>
            <p>Kelola label dan kategori tag untuk artikel Anda.</p>
        </div>

        <?php if (isset($sukses)): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i> <?php echo $sukses; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="tags-layout">

            <div class="panel-card panel-form">
                <?php
                // Logika Form Edit vs Tambah
                if (isset($_GET['edit'])) {
                    $id_edit = $_GET['edit'];
                    $result_edit = mysqli_query($conn, "SELECT * FROM tags WHERE id = '$id_edit'");
                    $data_edit = mysqli_fetch_assoc($result_edit);
                ?>
                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-edit"></i> Edit Tag</h2>
                    </div>
                    <form action="" method="POST">
                        <input type="hidden" name="id" value="<?= $data_edit['id'] ?>">
                        <div class="form-group">
                            <label class="form-label">Nama Tag</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($data_edit['name']) ?>" required>
                        </div>
                        <button type="submit" name="edit_tag" class="btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="tags.php" class="btn-cancel">Batal</a>
                    </form>

                <?php } else { ?>

                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-plus-circle"></i> Tambah Tag</h2>
                    </div>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label class="form-label">Nama Tag Baru</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Teknologi" required>
                        </div>
                        <button type="submit" name="add_tag" class="btn-primary">
                            <i class="fas fa-plus"></i> Tambah Tag
                        </button>
                    </form>
                <?php } ?>
            </div>

            <div class="panel-card panel-table">
                <div class="panel-header">
                    <h2 class="panel-title"><i class="fas fa-list"></i> Daftar Tags Tersedia</h2>
                </div>

                <div class="table-responsive">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th width="10%">No</th>
                                <th>Nama Tag</th>
                                <th width="20%" style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if (mysqli_num_rows($tags) > 0) {
                                while ($row = mysqli_fetch_assoc($tags)) { ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div style="font-weight:600; font-size:1rem; margin-bottom: 0.25rem;"><?= htmlspecialchars($row['name']) ?></div>
                                            <div class="slug-badge">/<?= htmlspecialchars($row['slug']) ?></div>
                                        </td>
                                        <td style="text-align: right;">
                                            <a href="tags.php?edit=<?= $row['id'] ?>" class="btn-icon" title="Edit">
                                                <i class="fas fa-pencil-alt"></i>
                                            </a>
                                            <a href="tags.php?hapus=<?= $row['id'] ?>" class="btn-icon delete" title="Hapus" onclick="return confirm('Yakin ingin menghapus tag ini?');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="3" style="text-align:center; padding: 3rem 1rem; color:var(--tag-text-muted);">
                                        <i class="fas fa-folder-open" style="font-size:3rem; margin-bottom:1rem; opacity:0.2;"></i><br>
                                        Belum ada data tag.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>
<script>
    // Function to toggle theme
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    }

    // Function to set theme based on user preference
    function setTheme() {
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            document.documentElement.setAttribute('data-theme', savedTheme);
        } else {
            // If no saved preference, check system preference
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-theme', prefersDark ? 'dark' : 'light');
        }
    }

    // Run setTheme on page load
    document.addEventListener('DOMContentLoaded', setTheme);

    // Listen for theme toggle event from header button
    document.addEventListener('themeToggle', function() {
        toggleTheme();
    });

    // Optional: Listen for system theme changes
    window.matchMedia('(prefers-color-scheme: dark)').addListener(function(e) {
        if (!localStorage.getItem('theme')) {
            document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
        }
    });

    document.querySelector('#themeToggleButton').addEventListener('click', function() {
        document.dispatchEvent(new Event('themeToggle'));
    });
</script>

<?php require_once '../partials/footer.php'; ?>