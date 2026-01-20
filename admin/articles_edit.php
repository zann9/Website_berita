<?php
ob_start();
$pageTitle = 'Edit Artikel';
$pageDescription = 'Edit artikel untuk Wakanda Blog';
require_once '../config.php';
require_once '../partials/header.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    echo '<script>window.location.href = "articles_list.php";</script>';
    exit;
}

$db = getDB();

// --- Query Artikel (Logic Tetap) ---
$query = '
    SELECT a.*, 
           u.username as author_username,
           u.full_name as author_name,
           u.avatar as author_avatar,
           c.name as category_name,
           c.slug as category_slug,
           c.color as category_color,
           (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id) as comment_count,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = FALSE) as pending_comments,
           (SELECT COUNT(*) FROM favorites f WHERE f.article_id = a.id) as favorite_count,
           GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR \', \') as tags_string
    FROM articles a
    LEFT JOIN users u ON a.author_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    LEFT JOIN article_tags at ON a.id = at.article_id
    LEFT JOIN tags t ON at.tag_id = t.id
    WHERE a.id = ?
    GROUP BY a.id
';
$stmt = $db->prepare($query);
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    echo '<script>window.location.href = "articles_list.php";</script>';
    exit;
}

$article['content'] = htmlspecialchars_decode($article['content'], ENT_QUOTES);

// Ambil Tags & Kategori
$stmt = $db->prepare('SELECT tag_id FROM article_tags WHERE article_id = ?');
$stmt->execute([$id]);
$selected_tag_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

$categories = $db->query('SELECT * FROM categories WHERE is_active = 1 ORDER BY name')->fetchAll();
$tags = $db->query('SELECT * FROM tags ORDER BY name')->fetchAll();

$errors = [];
$success = '';
$new_image_path = '';

// --- Handle Upload Gambar (Logic Backend Tetap) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['featured_image_upload']) && $_FILES['featured_image_upload']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload_dir = '../../uploads/articles/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    if ($_FILES['featured_image_upload']['error'] === UPLOAD_ERR_OK) {
        $original_name = $_FILES['featured_image_upload']['name'];
        $file_ext = pathinfo($original_name, PATHINFO_EXTENSION);
        $file_name = 'article_' . $id . '_' . time() . '.' . strtolower($file_ext);
        $file_path = $upload_dir . $file_name;

        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($finfo, $_FILES['featured_image_upload']['tmp_name']);
        finfo_close($finfo);

        if (in_array($file_type, $allowed_types)) {
            if (!empty($article['featured_image'])) {
                $old_image_path = '../../' . ltrim($article['featured_image'], '/');
                if (file_exists($old_image_path) && is_file($old_image_path)) {
                    @unlink($old_image_path);
                }
            }

            if (move_uploaded_file($_FILES['featured_image_upload']['tmp_name'], $file_path)) {
                $new_image_path = '/uploads/articles/' . $file_name;
                // Kita simpan path di variabel, update DB dilakukan di blok POST utama atau di sini
                // Agar preview jalan, kita biarkan logic update DB di bawah handle form utama
                // Namun karena kode asli melakukan update parsial di sini, kita ikuti kode asli:
                try {
                    $stmt = $db->prepare('UPDATE articles SET featured_image = ?, updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$new_image_path, $id]);
                    $article['featured_image'] = $new_image_path;
                    $success = 'Gambar thumbnail berhasil diperbarui!';
                } catch (Exception $e) {
                    $errors[] = 'Error update database: ' . $e->getMessage();
                }
            } else {
                $errors[] = 'Gagal menyimpan gambar';
            }
        } else {
            $errors[] = 'Format file tidak didukung.';
        }
    }
}

// --- Handle Form Submit Utama (Logic Backend Tetap) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_article'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Token CSRF tidak valid';
    } else {
        $title = trim($_POST['title'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = $_POST['content'] ?? '';
        $category_id = (int)($_POST['category_id'] ?? 0);
        $tag_ids = $_POST['tags'] ?? [];
        $featured_image = $new_image_path ?: ($_POST['featured_image'] ?? $article['featured_image']);
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');
        $is_published = isset($_POST['is_published']) ? 1 : 0;
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
        $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
        $reading_time = (int)($_POST['reading_time'] ?? 5);

        // Validasi Simple
        if (empty($title)) $errors[] = 'Judul wajib diisi';

        // Auto Slug
        $slug = trim($_POST['slug'] ?? '');
        if (empty($slug)) $slug = generateSlug($title);
        else $slug = generateSlug($slug);

        // Cek Slug Unik
        $stmt = $db->prepare('SELECT id FROM articles WHERE slug = ? AND id != ?');
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) $slug = $slug . '-' . time();

        if (empty($errors)) {
            try {
                $db->beginTransaction();
                $stmt = $db->prepare('
                    UPDATE articles SET 
                        title = ?, slug = ?, excerpt = ?, content = ?, category_id = ?, 
                        featured_image = ?, meta_title = ?, meta_description = ?, meta_keywords = ?, 
                        is_published = ?, is_featured = ?, is_pinned = ?, allow_comments = ?, 
                        reading_time = ?, updated_at = NOW()
                    WHERE id = ?
                ');

                $successExec = $stmt->execute([
                    $title,
                    $slug,
                    $excerpt,
                    $content,
                    $category_id ?: null,
                    $featured_image,
                    $meta_title,
                    $meta_description,
                    $meta_keywords,
                    $is_published,
                    $is_featured,
                    $is_pinned,
                    $allow_comments,
                    $reading_time,
                    $id
                ]);

                if ($successExec) {
                    // Update Tags
                    $db->prepare('DELETE FROM article_tags WHERE article_id = ?')->execute([$id]);
                    if (!empty($tag_ids)) {
                        foreach ($tag_ids as $tag_id) {
                            $db->prepare('INSERT INTO article_tags (article_id, tag_id) VALUES (?, ?)')->execute([$id, (int)$tag_id]);
                        }
                    }

                    if ($is_published && empty($article['published_at'])) {
                        $db->prepare('UPDATE articles SET published_at = NOW() WHERE id = ? AND published_at IS NULL')->execute([$id]);
                    }

                    $db->commit();

                    // Refresh Data
                    $stmt = $db->prepare($query);
                    $stmt->execute([$id]);
                    $article = $stmt->fetch();
                    $article['content'] = htmlspecialchars_decode($article['content'], ENT_QUOTES);

                    // Refresh Tags
                    $stmt = $db->prepare('SELECT tag_id FROM article_tags WHERE article_id = ?');
                    $stmt->execute([$id]);
                    $selected_tag_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    $success = 'Artikel berhasil diperbarui!';
                } else {
                    $errors[] = 'Gagal update database.';
                }
            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'Error: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="admin-container">
    <style>
        /* ===== ROOT VARIABLES & DARK MODE ===== */
        :root {
            /* Colors */
            --primary: #dc2626;
            --primary-hover: #b91c1c;
            --secondary: #10b981;

            /* Backgrounds */
            --bg-body: #f1f5f9;
            --bg-sidebar: #ffffff;
            --bg-card: #ffffff;
            --bg-input: #ffffff;

            /* Text & Borders */
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;

            /* Layout */
            --sidebar-width: 280px;
        }

        /* Dark Mode */
        [data-theme="dark"],
        body.dark-mode {
            --bg-body: #0f172a;
            --bg-sidebar: #1e293b;
            --bg-card: #1e293b;
            --bg-input: #334155;

            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;

            --primary: #ef4444;
            /* Sedikit lebih terang di dark mode */
        }

        /* ===== RESET & BASE ===== */
        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        /* ===== LAYOUT SYSTEM (FIXED FLEXBOX) ===== */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Sidebar Fixed */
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

        /* Main Content with Margin */
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            /* Kunci agar tidak tertumpuk */
            width: calc(100% - var(--sidebar-width));
            padding: 2rem;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        /* Footer Fix: Paksa footer agar tidak tertutup sidebar */
        footer,
        .footer,
        #footer {
            margin-left: var(--sidebar-width) !important;
            width: calc(100% - var(--sidebar-width)) !important;
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
            position: relative;
            z-index: 50;
        }

        /* ===== COMPONENTS ===== */
        /* Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-content h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }

        .header-content p {
            color: var(--text-muted);
            margin: 5px 0 0;
        }

        /* Buttons */
        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            transition: 0.2s;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
        }

        .btn-secondary {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-main);
        }

        .btn-secondary:hover {
            background: var(--bg-body);
            border-color: var(--primary);
            color: var(--primary);
        }

        /* Grid Form Layout */
        .form-grid {
            display: grid;
            grid-template-columns: 2.5fr 1fr;
            gap: 1.5rem;
        }

        /* Cards */
        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .panel-header {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(0, 0, 0, 0.02);
        }

        .panel-body {
            padding: 1.25rem;
        }

        /* Inputs */
        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            font-size: 0.9rem;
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

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        /* Image Preview Area */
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
            position: relative;
            color: var(--text-muted);
            transition: border-color 0.2s;
        }

        .image-preview-container:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .image-preview-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Checkbox Style */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: 0.2s;
        }

        .checkbox-group:hover {
            background: var(--bg-body);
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
            transition: 0.2s;
        }

        input:checked+.checkbox-content .checkbox-custom {
            background: var(--primary);
            border-color: var(--primary);
        }

        /* Sidebar Nav */
        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 1rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 6px;
            margin-bottom: 2px;
            transition: 0.2s;
        }

        .nav-item:hover {
            background: var(--bg-body);
            color: var(--primary);
        }

        .nav-item.active {
            background: rgba(220, 38, 38, 0.1);
            color: var(--primary);
            font-weight: 600;
        }

        /* Mobile Responsive */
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

            .form-grid {
                grid-template-columns: 1fr;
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
                font-size: 1.25rem;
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
            <nav style="padding: 1rem;">
                <a href="dashboard.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="articles_list.php" class="nav-item active"><i class="fas fa-newspaper"></i> Artikel</a>
                <a href="comments.php" class="nav-item"><i class="fas fa-comments"></i> Komentar</a>
                <a href="users.php" class="nav-item"><i class="fas fa-users"></i> Pengguna</a>
                <a href="settings.php" class="nav-item"><i class="fas fa-cog"></i> Pengaturan</a>

                <div style="margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <a href="../logout.php" class="nav-item" style="color: var(--primary);"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="page-header">
                <div class="header-content">
                    <h1>Edit Artikel</h1>
                    <p>Editing: <strong><?php echo htmlspecialchars($article['title']); ?></strong></p>
                </div>
                <div class="header-actions">
                    <a href="articles_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    <button type="submit" form="edit-form" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div style="background: rgba(239,68,68,0.1); border: 1px solid #ef4444; color: #ef4444; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem;">
                    <?php foreach ($errors as $err) echo "<div>• $err</div>"; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div style="background: rgba(16,185,129,0.1); border: 1px solid #10b981; color: #10b981; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="edit-form" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="submit_article" value="1">

                <div class="form-grid">
                    <div class="left-col">
                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-pen"></i> Konten Utama</div>
                            <div class="panel-body">
                                <div class="form-group">
                                    <label class="form-label">Judul</label>
                                    <input type="text" name="title" id="title" class="form-control" value="<?php echo htmlspecialchars($article['title'], ENT_QUOTES); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Slug</label>
                                    <input type="text" name="slug" id="slug" class="form-control" value="<?php echo htmlspecialchars($article['slug']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Excerpt</label>
                                    <textarea name="excerpt" class="form-control" rows="3"><?php echo htmlspecialchars($article['excerpt']); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Konten</label>
                                    <textarea name="content" id="content" class="form-control" style="min-height: 400px;"><?php echo htmlspecialchars($article['content']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="right-col">
                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-cog"></i> Publish</div>
                            <div class="panel-body">
                                <label class="checkbox-group">
                                    <input type="checkbox" name="is_published" value="1" <?php echo $article['is_published'] ? 'checked' : ''; ?> hidden>
                                    <div class="checkbox-content" style="display:flex; align-items:center; gap:0.5rem;">
                                        <div class="checkbox-custom"><i class="fas fa-check"></i></div>
                                        <span>Publish Sekarang</span>
                                    </div>
                                </label>
                                <label class="checkbox-group">
                                    <input type="checkbox" name="is_featured" value="1" <?php echo $article['is_featured'] ? 'checked' : ''; ?> hidden>
                                    <div class="checkbox-content" style="display:flex; align-items:center; gap:0.5rem;">
                                        <div class="checkbox-custom"><i class="fas fa-check"></i></div>
                                        <span>Featured</span>
                                    </div>
                                </label>
                                <button class="btn btn-primary" style="width:100%; justify-content:center; margin-top:1rem;">Update Artikel</button>
                            </div>
                        </div>

                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-image"></i> Thumbnail</div>
                            <div class="panel-body">
                                <div class="image-preview-container" id="preview-box" onclick="document.getElementById('img-upload').click()">
                                    <?php if (!empty($article['featured_image'])): ?>
                                        <img src="../<?php echo ltrim($article['featured_image'], '/'); ?>"
                                            style="width:100%; height:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <div style="text-align:center;">
                                            <i class="fas fa-cloud-upload-alt" style="font-size:2rem; margin-bottom:0.5rem;"></i><br>
                                            <span>Upload Foto</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="featured_image_upload" id="img-upload" hidden onchange="previewImage(this)">
                                <input type="hidden" name="featured_image" value="<?php echo htmlspecialchars($article['featured_image']); ?>">
                            </div>
                        </div>

                        <div class="panel-card">
                            <div class="panel-header"><i class="fas fa-folder"></i> Kategori</div>
                            <div class="panel-body">
                                <select name="category_id" class="form-control" style="margin-bottom:1rem;">
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $article['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="form-label">Tags</label>
                                <select name="tags[]" multiple class="form-control" style="height:120px;">
                                    <?php foreach ($tags as $tag): ?>
                                        <option value="<?php echo $tag['id']; ?>" <?php echo in_array($tag['id'], $selected_tag_ids) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tag['name']); ?>
                                        </option>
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
    // 1. Sidebar Toggle Mobile
    function toggleSidebar() {
        document.querySelector('.admin-sidebar').classList.toggle('active');
        document.querySelector('.sidebar-overlay').classList.toggle('active');
    }

    // 2. Dark Mode Sync
    function syncTheme() {
        const isDark = document.body.classList.contains('dark-mode') || localStorage.getItem('theme') === 'dark';
        if (isDark) document.documentElement.setAttribute('data-theme', 'dark');
        else document.documentElement.removeAttribute('data-theme');
    }
    syncTheme();
    // Observer jika class body berubah
    new MutationObserver(syncTheme).observe(document.body, {
        attributes: true,
        attributeFilter: ['class']
    });

    // 3. THUMBNAIL PREVIEW FIX (Client Side)
    // Fitur ini menampilkan gambar langsung setelah dipilih, tanpa submit form dulu
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                // Target div dengan ID preview-box
                const box = document.getElementById('preview-box');
                // Replace isi div dengan image baru
                box.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // 4. Auto Slug
    const title = document.getElementById('title');
    const slug = document.getElementById('slug');
    if (title && slug) {
        title.addEventListener('blur', function() {
            if (!slug.value) slug.value = this.value.toLowerCase().replace(/[^\w ]+/g, '').replace(/ +/g, '-');
        });
    }

    // 5. Checkbox Style Handler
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
        // Init state saat load
        input.dispatchEvent(new Event('change'));
    });
</script>

<?php
ob_end_flush();
require_once '../partials/footer.php';
?>