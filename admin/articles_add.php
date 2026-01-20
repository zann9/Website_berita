<?php
// articles_add.php - FINAL VERSION WITH NOTIFICATION
ob_start();

$pageTitle = 'Tambah Artikel Baru';
$pageDescription = 'Buat artikel baru untuk Wakanda Blog';

require_once '../config.php';
require_once '../partials/header.php';

requireAdmin();
$db = getDB();

// Data Dropdown
$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$tags = $db->query('SELECT * FROM tags ORDER BY name')->fetchAll();

$errors = [];
$success = '';

// --- LOGIKA SIMPAN DATA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        // 1. Initial Variables
        $title = trim($_POST['title'] ?? '');

        // Sanitasi konten
        $content = $_POST['content'] ?? '';
        $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');

        $excerpt = trim($_POST['excerpt'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $tag_ids = $_POST['tags'] ?? [];

        // Checkbox Logic
        $is_featured = isset($_POST['featured']) ? 1 : 0;
        $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;

        // Draft vs Publish logic
        $is_draft = isset($_POST['draft']) && $_POST['draft'] == '1';
        $is_published = !$is_draft;

        // Generate Slug
        $slug = generateSlug($title);

        // Validasi Wajib
        if (empty($title)) $errors[] = 'Judul wajib diisi.';
        if (empty($content)) $errors[] = 'Konten wajib diisi.';

        // 2. Handle Upload Gambar
        $image_db_path = null;

        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            $fileExt = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
            $fileType = $_FILES['featured_image']['type']; // Ambil mime type asli (image/jpeg, dll)

            if (!in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $errors[] = 'Format gambar harus JPG, PNG, GIF, atau WebP.';
            } elseif ($_FILES['featured_image']['size'] > $maxSize) {
                $errors[] = 'Ukuran gambar maksimal 5MB.';
            } else {
                $uploadDir = '../uploads/articles/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = uniqid('art_') . '_' . time() . '.' . $fileExt;
                $targetFile = $uploadDir . $fileName;

                // --- BAGIAN INI DIMODIFIKASI ---
                if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetFile)) {
                    $image_db_path = 'uploads/articles/' . $fileName;

                    // ============================================================
                    // TAMBAHAN: SIMPAN JUGA KE TABEL MEDIA AGAR MUNCUL DI GALERI
                    // ============================================================
                    try {
                        // Pastikan $db terhubung. Menggunakan $_POST['title'] sebagai caption
                        $mediaCaption = $_POST['title'] ?? $fileName;
                        $mediaSize = $_FILES['featured_image']['size'];
                        $userId = $_SESSION['user_id']; // Pastikan session sudah start

                        $stmtMedia = $db->prepare("
                            INSERT INTO media (caption, filename, filepath, filesize, mime_type, alt_text, uploaded_by, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                        ");

                        $stmtMedia->execute([
                            $mediaCaption,   // caption
                            $fileName,       // filename
                            $image_db_path,  // filepath (format relative)
                            $mediaSize,      // filesize
                            $fileType,       // mime_type
                            $mediaCaption,   // alt_text
                            $userId          // uploaded_by
                        ]);
                    } catch (Exception $e) {
                        // Error diam-diam agar artikel tetap tersimpan meski insert media gagal
                    }
                    // ============================================================

                } else {
                    $errors[] = 'Gagal memindahkan file gambar.';
                }
            }
        }

        // Cek Slug Unik
        $stmt = $db->prepare('SELECT id FROM articles WHERE slug = ?');
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $slug = $slug . '-' . time();
        }

        // 3. Simpan Database
        if (empty($errors)) {
            try {
                $db->beginTransaction();

                $published_at = $is_published ? date('Y-m-d H:i:s') : null;
                $clean_content = htmlspecialchars_decode($content);
                $word_count = str_word_count(strip_tags($clean_content));
                $reading_time = max(1, ceil($word_count / 200));

                // Insert Artikel
                $stmt = $db->prepare('
                    INSERT INTO articles 
                    (title, slug, content, excerpt, featured_image, category_id, author_id, 
                     is_featured, is_published, allow_comments, reading_time, published_at, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ');

                $stmt->execute([
                    $title,
                    $slug,
                    $content,
                    $excerpt,
                    $image_db_path,
                    $category_id ?: null,
                    $_SESSION['user_id'],
                    $is_featured,
                    $is_published ? 1 : 0,
                    $allow_comments,
                    $reading_time,
                    $published_at
                ]);

                $article_id = $db->lastInsertId();

                // Insert Tags
                if (!empty($tag_ids)) {
                    foreach ($tag_ids as $tag_id) {
                        $stmt = $db->prepare('INSERT INTO article_tags (article_id, tag_id) VALUES (?, ?)');
                        $stmt->execute([$article_id, (int)$tag_id]);
                    }
                }
                // ========================================================
                // 4. INSERT NOTIFIKASI (VERSI FIX & STABIL)
                // ========================================================
                if ($is_published) {
                    try {
                        // Ambil nama penulis
                        $stmtAuthor = $db->prepare("SELECT full_name, username FROM users WHERE id = ?");
                        $stmtAuthor->execute([$_SESSION['user_id']]);
                        $authData = $stmtAuthor->fetch();
                        $authorName = $authData['full_name'] ?? $authData['username'] ?? 'Admin';

                        $notifTitle = "Artikel Baru";
                        $notifMessage = "$authorName baru saja mempublish: $title";

                        // Query ini mengirim notifikasi ke SEMUA user (KECUALI si pembuat artikel)
                        // Pastikan tabel `notifications` punya kolom: user_id, title, message, type, related_id, related_type, is_read, created_at
                        $sqlNotif = "
                            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, is_read, created_at)
                            SELECT id, ?, ?, 'new_article', ?, 'article', 0, NOW()
                            FROM users 
                            WHERE id != ?  -- Supaya admin yg posting tidak dapat notif sendiri
                        ";

                        $stmtNotif = $db->prepare($sqlNotif);
                        $stmtNotif->execute([$notifTitle, $notifMessage, $article_id, $_SESSION['user_id']]);
                    } catch (Exception $e) {
                        // Silent fail: Biarkan error agar artikel tetap ter-publish meski notif gagal
                        // error_log($e->getMessage());
                    }
                }
                // ========================================================
                $db->commit();

                // 5. Redirect
                if ($is_published) {
                    header("Location: ../article.php?slug=" . urlencode($slug));
                } else {
                    $_SESSION['success_message'] = 'Draft berhasil disimpan.';
                    header("Location: edit_article.php?id=" . $article_id);
                }
                exit;
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="admin-container">
    <style>
        /* CSS SAMA SEPERTI SEBELUMNYA */
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --bg-body: #f1f5f9;
            --bg-card: #ffffff;
            --bg-input: #ffffff;
            --bg-sidebar: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
        }

        [data-theme="dark"],
        body.dark-mode {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --bg-input: #334155;
            --bg-sidebar: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --primary: #ef4444;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            font-family: -apple-system, sans-serif;
        }

        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .admin-sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            z-index: 100;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }

        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 2rem;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        footer,
        .footer,
        #footer {
            margin-left: var(--sidebar-width) !important;
            width: calc(100% - var(--sidebar-width)) !important;
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            position: relative;
            z-index: 50;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .header-content h1 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-secondary {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 2.5fr 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 900px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .panel-header {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(0, 0, 0, 0.02);
            color: var(--text-main);
        }

        .panel-body {
            padding: 1.25rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--text-main);
        }

        .form-control {
            width: 100%;
            padding: 0.7rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            background: var(--bg-input);
            color: var(--text-main);
            font-size: 0.95rem;
        }

        .image-preview-container {
            width: 100%;
            height: 200px;
            background: var(--bg-body);
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            cursor: pointer;
            color: var(--text-muted);
            transition: 0.2s;
        }

        .image-preview-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .editor-wrapper {
            border: 1px solid var(--border-color);
            border-radius: 6px;
        }

        .editor-toolbar {
            padding: 0.5rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            background: rgba(0, 0, 0, 0.02);
        }

        .editor-toolbar button {
            padding: 5px 10px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
            color: var(--text-main);
        }

        .checkbox-group input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            position: relative;
        }

        .checkbox-custom {
            width: 18px;
            height: 18px;
            border: 2px solid var(--border-color);
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 10px;
        }

        .checkbox-group input:checked+.checkbox-content .checkbox-custom {
            background: var(--primary);
            border-color: var(--primary);
        }

        .mobile-toggle {
            display: none;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 1024px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }

            .admin-sidebar.active {
                transform: translateX(0);
            }

            .admin-main {
                margin-left: 0;
                width: 100%;
                padding: 1rem;
            }

            footer,
            .footer,
            #footer {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .mobile-toggle {
                display: flex;
                position: fixed;
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                background: var(--primary);
                color: white;
                border-radius: 50%;
                align-items: center;
                justify-content: center;
                z-index: 200;
                border: none;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            }

            .sidebar-overlay {
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 90;
                display: none;
            }

            .sidebar-overlay.active {
                display: block;
            }
        }
    </style>

    <button class="mobile-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div style="padding: 1.5rem; text-align: center; border-bottom: 1px solid var(--border-color);">
                <i class="fas fa-user-shield" style="font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem;"></i>
                <h3 style="font-size: 1.1rem; color: var(--text-main); margin:0;">Admin Panel</h3>
            </div>
            <nav style="padding: 1rem;">
                <a href="dashboard.php" class="btn btn-secondary" style="width:100%; justify-content:flex-start; margin-bottom:5px; border:none;"><i class="fas fa-home"></i> Dashboard</a>
                <a href="articles_list.php" class="btn btn-primary" style="width:100%; justify-content:flex-start; margin-bottom:5px;"><i class="fas fa-newspaper"></i> Artikel</a>
                <a href="comments.php" class="btn btn-secondary" style="width:100%; justify-content:flex-start; margin-bottom:5px; border:none;"><i class="fas fa-comments"></i> Komentar</a>
                <a href="users.php" class="btn btn-secondary" style="width:100%; justify-content:flex-start; margin-bottom:5px; border:none;"><i class="fas fa-users"></i> Pengguna</a>
                <div style="margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <a href="../logout.php" class="btn btn-secondary" style="width:100%; justify-content:flex-start; color: var(--primary); border:none;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="page-header">
                <div class="header-content">
                    <h1>Tambah Artikel</h1>
                    <p>Buat konten menarik untuk blog Anda</p>
                </div>
                <div class="header-actions">
                    <a href="articles_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div style="background: rgba(239,68,68,0.1); border: 1px solid #ef4444; color: #ef4444; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem;">
                    <?php foreach ($errors as $err) echo "<div>• $err</div>"; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="add-form" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="draft" id="draft-field" value="0">

                <div class="form-grid">
                    <div class="left-col">
                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-pen"></i> Konten Utama</div>
                            <div class="panel-body">
                                <div class="form-group">
                                    <label class="form-label">Judul Artikel</label>
                                    <input type="text" name="title" id="title" class="form-control" required placeholder="Judul artikel..." value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Slug (URL)</label>
                                    <input type="text" name="slug" id="slug" class="form-control" readonly style="background: var(--bg-body); cursor: not-allowed; opacity:0.8;" placeholder="Auto-generate...">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Ringkasan (Excerpt)</label>
                                    <textarea name="excerpt" class="form-control" rows="3" placeholder="Ringkasan singkat..."><?php echo isset($_POST['excerpt']) ? htmlspecialchars($_POST['excerpt']) : ''; ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Isi Artikel</label>
                                    <div class="editor-wrapper">
                                        <div class="editor-toolbar">
                                            <button type="button" onclick="formatText('bold')"><i class="fas fa-bold"></i></button>
                                            <button type="button" onclick="formatText('italic')"><i class="fas fa-italic"></i></button>
                                            <button type="button" onclick="formatText('h2')">H2</button>
                                            <button type="button" onclick="formatText('h3')">H3</button>
                                            <button type="button" onclick="formatText('ul')"><i class="fas fa-list-ul"></i></button>
                                            <button type="button" onclick="insertImage()"><i class="fas fa-image"></i></button>
                                            <button type="button" onclick="formatText('p')">P</button>
                                        </div>
                                        <textarea name="content" id="content" class="form-control" style="min-height: 400px; border:none; box-shadow:none; border-radius:0 0 6px 6px;" required placeholder="Tulis isi artikel di sini..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="right-col">
                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-paper-plane"></i> Publikasi</div>
                            <div class="panel-body">
                                <label class="checkbox-group">
                                    <input type="checkbox" name="featured" value="1">
                                    <div class="checkbox-content" style="display:flex; align-items:center; gap:0.5rem;">
                                        <div class="checkbox-custom"><i class="fas fa-check"></i></div>
                                        <span style="color:var(--text-main);">Featured Article</span>
                                    </div>
                                </label>
                                <label class="checkbox-group">
                                    <input type="checkbox" name="allow_comments" value="1" checked>
                                    <div class="checkbox-content" style="display:flex; align-items:center; gap:0.5rem;">
                                        <div class="checkbox-custom"><i class="fas fa-check"></i></div>
                                        <span style="color:var(--text-main);">Izinkan Komentar</span>
                                    </div>
                                </label>
                                <div style="display: flex; gap: 10px; margin-top: 1.5rem;">
                                    <button type="button" onclick="submitForm(1)" class="btn btn-secondary" style="flex:1;">Draft</button>
                                    <button type="button" onclick="submitForm(0)" class="btn btn-primary" style="flex:1;">Publish</button>
                                </div>
                            </div>
                        </div>

                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-image"></i> Thumbnail</div>
                            <div class="panel-body">
                                <div class="image-preview-container" id="preview-box" onclick="document.getElementById('img-upload').click()">
                                    <div style="text-align:center;">
                                        <i class="fas fa-cloud-upload-alt" style="font-size:2rem; margin-bottom:0.5rem;"></i><br>
                                        <span>Upload Foto</span>
                                    </div>
                                </div>
                                <input type="file" name="featured_image" id="img-upload" hidden onchange="previewImage(this)">
                            </div>
                        </div>

                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-folder"></i> Kategori</div>
                            <div class="panel-body">
                                <label class="form-label">Kategori</label>
                                <select name="category_id" class="form-control" style="margin-bottom:1rem;">
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="form-label">Tags</label>
                                <select name="tags[]" multiple class="form-control" style="height:120px;">
                                    <?php foreach ($tags as $tag): ?>
                                        <option value="<?php echo $tag['id']; ?>"><?php echo htmlspecialchars($tag['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.querySelector('.admin-sidebar').classList.toggle('active');
        document.querySelector('.sidebar-overlay').classList.toggle('active');
    }

    function syncTheme() {
        const isDark = document.body.classList.contains('dark-mode') || localStorage.getItem('theme') === 'dark';
        if (isDark) document.documentElement.setAttribute('data-theme', 'dark');
        else document.documentElement.removeAttribute('data-theme');
    }
    syncTheme();
    new MutationObserver(syncTheme).observe(document.body, {
        attributes: true,
        attributeFilter: ['class']
    });

    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const box = document.getElementById('preview-box');
                box.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    const title = document.getElementById('title');
    const slug = document.getElementById('slug');
    if (title && slug) {
        title.addEventListener('blur', function() {
            if (!slug.value) slug.value = this.value.toLowerCase().replace(/[^\w ]+/g, '').replace(/ +/g, '-');
        });
    }

    function submitForm(isDraft) {
        document.getElementById('draft-field').value = isDraft;
        document.getElementById('add-form').submit();
    }

    function formatText(cmd) {
        const txt = document.getElementById('content');
        const start = txt.selectionStart;
        const end = txt.selectionEnd;
        const sel = txt.value.substring(start, end);
        let replace = sel;

        if (cmd === 'bold') replace = `<strong>${sel}</strong>`;
        if (cmd === 'italic') replace = `<em>${sel}</em>`;
        if (cmd === 'h2') replace = `\n<h2>${sel}</h2>\n`;
        if (cmd === 'h3') replace = `\n<h3>${sel}</h3>\n`;
        if (cmd === 'p') replace = `\n<p>${sel}</p>\n`;
        if (cmd === 'ul') replace = `\n<ul>\n  <li>${sel}</li>\n</ul>\n`;

        txt.value = txt.value.substring(0, start) + replace + txt.value.substring(end);
    }

    function insertImage() {
        const url = prompt("Masukkan URL Gambar:");
        if (url) {
            const txt = document.getElementById('content');
            txt.value += `\n<img src="${url}" style="max-width:100%; height:auto;">\n`;
        }
    }

    // Checkbox Visual Sync
    document.querySelectorAll('.checkbox-group input').forEach(input => {
        input.addEventListener('change', function() {
            const box = this.nextElementSibling.querySelector('.checkbox-custom');
            if (this.checked) {
                box.style.background = 'var(--primary)';
                box.style.borderColor = 'var(--primary)';
            } else {
                box.style.background = 'transparent';
                box.style.borderColor = 'var(--border-color)';
            }
        });
        input.dispatchEvent(new Event('change'));
    });
</script>

<?php
ob_end_flush();
require_once '../partials/footer.php';
?>