<?php
// FILE: article.php

// ==========================================
// 1. KONFIGURASI DAN KONEKSI DATABASE (ASLI)
// ==========================================
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. VALIDASI SLUG
$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header('Location: index.php');
    exit;
}

$db = getDB();
$user_id = $_SESSION['user_id'] ?? null;

// 3. AMBIL DATA ARTIKEL
$stmt = $db->prepare('
    SELECT 
        a.*,
        u.username, u.full_name, u.avatar as author_avatar, u.bio as author_bio,
        c.name as category_name, c.slug as category_slug, c.color as category_color,
        (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) as comment_count,
        (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count,
        (SELECT COUNT(*) FROM favorites f WHERE f.article_id = a.id) as favorite_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.slug = ? AND a.is_published = 1
');

$stmt->execute([$slug]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    header('Location: index.php');
    exit;
}

$article_id = $article['id'];
$authorName = $article['full_name'] ?? $article['username'] ?? 'Author';

// 4. CEK USER SESSION VALID
if ($user_id) {
    $stmtCheck = $db->prepare("SELECT id FROM users WHERE id = ?");
    $stmtCheck->execute([$user_id]);
    if ($stmtCheck->rowCount() === 0) {
        session_destroy();
        header("Location: login.php?msg=session_expired");
        exit;
    }
}

// 5. SISTEM LIMIT GUEST
if (!$user_id) {
    if (!checkGuestArticleLimit()) {
        $pageTitle = 'Akses Dibatasi';
        require_once 'partials/header.php';
?>
        <style>
            .lock-screen {
                min-height: 80vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--bg-body);
                color: var(--text-main);
                font-family: 'Inter', sans-serif;
                padding: 20px;
                transition: background 0.3s ease;
            }

            .lock-card {
                background: var(--bg-card);
                padding: 3rem;
                border-radius: 24px;
                border: 1px solid var(--border-color);
                text-align: center;
                max-width: 500px;
                width: 100%;
                box-shadow: var(--shadow-soft);
            }

            .lock-icon {
                font-size: 4rem;
                margin-bottom: 1.5rem;
                color: var(--accent-primary);
            }

            .lock-btn {
                background: var(--accent-primary);
                color: white;
                padding: 12px 24px;
                border-radius: 50px;
                text-decoration: none;
                font-weight: 700;
                display: inline-block;
                margin-top: 1rem;
                border: none;
            }
        </style>
        <div class="lock-screen">
            <div class="lock-card">
                <i class="fas fa-lock lock-icon"></i>
                <h2 style="margin-bottom: 1rem;">Premium Access Only</h2>
                <p style="margin-bottom: 2rem; color: var(--text-muted);">
                    Anda telah mencapai batas baca gratis. Silakan login atau daftar untuk melanjutkan.
                </p>
                <div style="display:flex; gap:10px; justify-content:center;">
                    <a href="login_user.php" class="lock-btn" style="background:transparent; border:2px solid var(--accent-primary); color:var(--text-main);">Masuk</a>
                    <a href="register.php" class="lock-btn" style="background:transparent; border:2px solid var(--accent-primary); color:var(--text-main);">Daftar</a>
                </div>
            </div>
        </div>
<?php
        require_once 'partials/footer.php';
        exit;
    }
    recordGuestArticleView($article_id);
}

// 6. UPDATE VIEW
$db->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$article_id]);

// 7. HANDLE KOMENTAR (MODIFIKASI AUTO APPROVE)
$commentMsg = '';
$commentError = '';
$stmtSetting = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'comments_enabled'");
$settingVal = $stmtSetting->fetchColumn();
$isCommentsEnabled = ($settingVal === 'true' || $settingVal === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    if (!$isCommentsEnabled) {
        $commentError = "Komentar dinonaktifkan.";
    } elseif (!$user_id) {
        $commentError = "Silakan login.";
    } else {
        $content = trim($_POST['content']);
        if (!empty($content)) {
            try {
                // --- LOGIKA BARU: CEK AUTO APPROVE ---
                $isApproved = 0; // Default Pending
                try {
                    $stmtApprove = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'comment_auto_approve'");
                    if ($stmtApprove && $stmtApprove->rowCount() > 0) {
                        $val = $stmtApprove->fetchColumn();
                        if ($val == '1') {
                            $isApproved = 1; // Auto Approve Aktif
                        }
                    }
                } catch (Exception $ex) { /* Ignore error table not found */
                }

                // INSERT DENGAN STATUS YANG SUDAH DITENTUKAN
                // INSERT KOMENTAR
                $stmt = $db->prepare("INSERT INTO comments (article_id, user_id, content, is_approved, created_at) VALUES (?, ?, ?, ?, NOW())");

                if ($stmt->execute([$article_id, $user_id, htmlspecialchars($content), $isApproved])) {

                    // --- [MULAI KODE BARU] CATAT AKTIVITAS ---
                    if (function_exists('logActivity')) {
                        $logTitle = $article['title'] ?? 'Artikel';
                        // Memotong judul jika kepanjangan
                        if (strlen($logTitle) > 30) $logTitle = substr($logTitle, 0, 30) . '...';

                        logActivity($user_id, 'Komentar', 'Mengomentari artikel: ' . $logTitle);
                    }
                    // --- [AKHIR KODE BARU] ---

                    // Redirect Pesan Sukses
                    $msgType = ($isApproved == 1) ? "comment_success_approved" : "comment_success";
                    header("Location: article.php?slug=" . urlencode($slug) . "&msg=" . $msgType . "#comments");
                    exit;
                }
            } catch (Exception $e) {
                $commentError = "Gagal: " . $e->getMessage();
            }
        } else {
            $commentError = "Komentar kosong.";
        }
    }
}

// Handle Pesan Sukses
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'comment_success') {
        $commentMsg = "Komentar terkirim! Menunggu moderasi admin.";
    } elseif ($_GET['msg'] === 'comment_success_approved') {
        $commentMsg = "Komentar berhasil diterbitkan!";
    }
}

// 8. AMBIL DATA KOMENTAR
$sqlComments = "SELECT c.*, u.username, u.full_name, u.avatar 
                FROM comments c 
                LEFT JOIN users u ON c.user_id = u.id 
                WHERE c.article_id = ? AND c.is_approved = 1
                ORDER BY c.created_at DESC";
$stmt = $db->prepare($sqlComments);
$stmt->execute([$article_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 9. STATUS LIKE & FAVORITE
$is_liked = false;
$is_favorited = false;
if ($user_id) {
    $is_liked = $db->query("SELECT COUNT(*) FROM likes WHERE article_id = $article_id AND user_id = $user_id")->fetchColumn() > 0;
    $is_favorited = $db->query("SELECT COUNT(*) FROM favorites WHERE article_id = $article_id AND user_id = $user_id")->fetchColumn() > 0;
}

// 10. ARTIKEL TERKAIT
$stmtRel = $db->prepare("SELECT title, slug, created_at, featured_image FROM articles WHERE category_id = ? AND id != ? AND is_published = 1 ORDER BY created_at DESC LIMIT 3");
$stmtRel->execute([$article['category_id'], $article_id]);
$related_articles = $stmtRel->fetchAll(PDO::FETCH_ASSOC);

// 11. SETUP GAMBAR
$featImg = $article['featured_image'] ?? '';
if (empty($featImg) && preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $article['content'], $match)) {
    $featImg = $match['src'];
}

$pageTitle = htmlspecialchars($article['title']);
require_once 'partials/header.php';
?>

<style>
    /* 1. CSS VARIABLES */
    :root {
        /* Colors */
        --art-primary: #dc2626;
        /* Red */
        --art-accent: #fee2e2;
        /* Light Red */

        /* Light Mode (Default) */
        --bg-body: #f8fafc;
        --bg-card: #ffffff;
        --text-main: #1e293b;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
        --shadow-soft: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --art-radius: 16px;
    }

    /* 2. DARK MODE (EXACT MATCH WITH FOOTER/HEADER) */
    [data-bs-theme="dark"] body,
    body.dark-mode,
    body.dark-theme,
    :root[data-theme="dark"] {
        --bg-body: #0f172a !important;
        /* Dark Slate (Background) */
        --bg-card: #1e293b !important;
        /* Lighter Slate (Card) */

        --text-main: #f1f5f9 !important;
        /* White Text */
        --text-muted: #94a3b8 !important;
        /* Muted Text */

        --border-color: #334155 !important;
        /* Dark Border */
        --art-accent: #331010 !important;
        /* Dark Red Accent */
        --shadow-soft: 0 4px 6px -1px rgba(0, 0, 0, 0.5) !important;
        --art-primary: #ef4444 !important;
        /* Brighter Red */
    }

    /* 3. GLOBAL RESET */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background-color: var(--bg-body);
        color: var(--text-main);
        font-family: 'Inter', system-ui, sans-serif;
        overflow-x: hidden;
        line-height: 1.6;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Container */
    .article-page-wrapper {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1.5rem 4rem;
    }

    /* 4. HERO SECTION */
    .hero-wrapper {
        position: relative;
        width: 100%;
        height: 60vh;
        min-height: 400px;
        margin-bottom: 3rem;
        background-color: #000;
    }

    .hero-bg {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.7;
    }

    .hero-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        background: linear-gradient(to top, var(--bg-body), transparent);
        padding: 4rem 1.5rem 0;
        z-index: 2;
    }

    .hero-content {
        position: relative;
        z-index: 3;
        max-width: 1000px;
        margin: -80px auto 0;
        text-align: center;
    }

    .hero-title {
        font-size: clamp(2rem, 5vw, 3rem);
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
        color: var(--text-main);
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    [data-bs-theme="dark"] .hero-title,
    body.dark-mode .hero-title {
        color: #fff;
        text-shadow: none;
    }

    .category-pill {
        display: inline-block;
        padding: 6px 16px;
        background: var(--art-primary);
        color: white;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 1rem;
    }

    /* 5. GRID SYSTEM */
    .content-grid {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 3rem;
        align-items: start;
        max-width: 100%;
    }

    .main-column {
        min-width: 0;
    }

    /* 6. ARTICLE CARD */
    .article-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--art-radius);
        padding: 2.5rem;
        box-shadow: var(--shadow-soft);
        width: 100%;
    }

    /* TYPOGRAPHY */
    .article-body {
        font-size: 1.1rem;
        line-height: 1.8;
        color: var(--text-main);
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .article-body img,
    .article-body iframe {
        max-width: 100% !important;
        height: auto !important;
        border-radius: 12px;
        margin: 2rem 0;
        display: block;
    }

    .article-body h2 {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 2.5rem 0 1rem;
        color: var(--text-main);
        border-left: 4px solid var(--art-primary);
        padding-left: 1rem;
    }

    .article-body blockquote {
        background: var(--art-accent);
        border-left: 4px solid var(--art-primary);
        padding: 1.5rem;
        margin: 2rem 0;
        border-radius: 8px;
        font-style: italic;
        color: var(--text-main);
    }

    /* Dark mode blockquote fix */
    body.dark-mode .article-body blockquote {
        background: rgba(220, 38, 38, 0.1);
        color: #ffcccc;
    }

    /* 7. ACTIONS & TAGS */
    .article-tags-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 2rem;
    }

    .article-tag {
        background: var(--bg-body);
        border: 1px solid var(--border-color);
        padding: 6px 12px;
        border-radius: 8px;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 600;
        transition: 0.2s;
    }

    .article-tag:hover {
        background: var(--art-primary);
        color: white;
        border-color: var(--art-primary);
    }

    .action-row {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        padding-top: 2rem;
        border-top: 1px solid var(--border-color);
    }

    .btn-act {
        padding: 10px 20px;
        border-radius: 50px;
        cursor: pointer;
        border: 2px solid var(--border-color);
        background: var(--bg-card);
        color: var(--text-main);
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: 0.2s;
    }

    .btn-act:hover {
        border-color: var(--art-primary);
        color: var(--art-primary);
    }

    .btn-act.active {
        background: var(--art-primary);
        border-color: var(--art-primary);
        color: white;
    }

    /* 8. AUTHOR & COMMENTS */
    .author-box {
        display: flex;
        align-items: center;
        gap: 20px;
        margin: 3rem 0;
        padding: 20px;
        background: var(--bg-body);
        border-radius: 16px;
        border: 1px solid var(--border-color);
    }

    .author-img {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        object-fit: cover;
    }

    .comment-item {
        display: flex;
        gap: 15px;
        margin-bottom: 1.5rem;
    }

    .comment-bubble {
        flex: 1;
        background: var(--bg-body);
        padding: 1.25rem;
        border-radius: 0 16px 16px 16px;
        border: 1px solid var(--border-color);
        min-width: 0;
    }

    /* 9. SIDEBAR */
    .sidebar-sticky {
        position: sticky;
        top: 100px;
    }

    .sidebar-card {
        background: var(--bg-card);
        padding: 1.5rem;
        border-radius: 16px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-soft);
    }

    .related-item {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
        text-decoration: none;
        align-items: center;
        padding: 10px;
        border-radius: 12px;
        transition: 0.2s;
    }

    .related-item:hover {
        background: var(--bg-body);
    }

    .related-thumb {
        width: 80px;
        height: 60px;
        border-radius: 8px;
        object-fit: cover;
        background: #333;
    }

    /* 10. SCROLL BAR */
    .scroll-progress-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        z-index: 9999;
    }

    .scroll-progress-bar {
        height: 100%;
        width: 0%;
        background: var(--art-primary);
        transition: width 0.1s;
    }

    /* 11. RESPONSIVE */
    @media (max-width: 992px) {
        .content-grid {
            grid-template-columns: 1fr;
        }

        .hero-wrapper {
            height: 50vh;
            margin-bottom: 2rem;
        }

        .hero-content {
            margin-top: -60px;
        }

        .sidebar-sticky {
            position: static;
            margin-top: 3rem;
        }
    }

    @media (max-width: 768px) {
        .article-card {
            padding: 1.5rem;
        }

        .hero-title {
            font-size: 2rem;
        }

        .action-row {
            flex-direction: column;
            width: 100%;
        }

        .btn-act {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="scroll-progress-container">
    <div class="scroll-progress-bar" id="scrollProgress"></div>
</div>

<button id="backToTop" onclick="window.scrollTo({top:0, behavior:'smooth'})" style="position:fixed; bottom:30px; right:30px; width:50px; height:50px; background:var(--art-primary); color:white; border:none; border-radius:50%; cursor:pointer; opacity:0; transition:0.3s; z-index:99;">
    <i class="fas fa-arrow-up"></i>
</button>

<header class="article-hero">
    <?php if ($featImg): ?>
        <img src="<?= htmlspecialchars($featImg) ?>" alt="<?= $pageTitle ?>" class="article-hero-bg">
    <?php else: ?>
        <div class="article-hero-bg" style="background: linear-gradient(135deg, #1a1a1a, #000000);"></div>
    <?php endif; ?>

    <div class="article-hero-overlay"></div>

    <div class="article-hero-content">
        <div class="article-hero-inner">
            <span class="article-category-badge" style="background: <?= $article['category_color'] ?? '#e63946' ?>">
                <?= htmlspecialchars($article['category_name'] ?? 'Artikel') ?>
            </span>
            <h1 class="article-hero-title"><?= $pageTitle ?></h1>
            <div class="article-hero-meta">
                <div class="article-hero-meta-item">
                    <i class="far fa-user" style="color:var(--art-primary)"></i>
                    <span><?= htmlspecialchars($authorName) ?></span>
                </div>
                <span>&bull;</span>
                <div class="article-hero-meta-item">
                    <i class="far fa-calendar" style="color:var(--art-primary)"></i>
                    <span><?= date('d M Y', strtotime($article['created_at'])) ?></span>
                </div>
                <span>&bull;</span>
                <div class="article-hero-meta-item">
                    <i class="far fa-eye" style="color:var(--art-primary)"></i>
                    <span><?= number_format($article['views']) ?> views</span>
                </div>
                <span>&bull;</span>
                <div class="article-hero-meta-item reading-time-badge" style="border:1px solid rgba(255,255,255,0.3); background:rgba(0,0,0,0.3); padding:4px 12px; border-radius:20px;">
                    <i class="far fa-clock" style="color:var(--art-primary)"></i>
                    <span id="readingTime"></span>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
    /* HERO CSS (Embedded for convenience) */
    .article-hero {
        position: relative;
        width: 100%;
        height: 70vh;
        min-height: 500px;
        max-height: 700px;
        overflow: hidden;
        margin-bottom: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #000;
    }

    .article-hero-bg {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scale(1.05);
        transition: transform 8s ease-out;
        z-index: 0;
        opacity: 0.6;
    }

    .article-hero:hover .article-hero-bg {
        transform: scale(1.1);
    }

    .article-hero-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0.7) 0%, rgba(0, 0, 0, 0.4) 40%, rgba(0, 0, 0, 0.9) 80%, var(--bg-body) 100%);
    }

    [data-bs-theme="dark"] .article-hero-overlay,
    body.dark-mode .article-hero-overlay {
        background: linear-gradient(to bottom, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.5) 40%, rgba(0, 0, 0, 0.95) 90%, var(--bg-body) 100%);
    }

    .article-hero-content {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 900px;
        padding: 0 20px;
        text-align: center;
        margin-top: 40px;
    }

    .article-hero-title {
        font-size: clamp(2.5rem, 6vw, 4rem);
        font-weight: 900;
        line-height: 1.1;
        color: #ffffff;
        margin-bottom: 24px;
        text-shadow: 0 4px 20px rgba(0, 0, 0, 0.8);
        animation: slideInUp 1s ease-out;
        word-wrap: break-word;
    }

    .article-category-badge {
        display: inline-block;
        padding: 8px 20px;
        background: var(--art-primary);
        color: white;
        border-radius: 50px;
        font-size: 0.9rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 24px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        animation: slideInDown 0.8s ease-out;
    }

    .article-hero-meta {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: 25px;
        color: rgba(255, 255, 255, 0.95);
        font-size: 1rem;
        font-weight: 500;
        text-shadow: 0 2px 5px rgba(0, 0, 0, 0.8);
        animation: fadeIn 1.2s ease-out;
    }

    .article-hero-meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }
</style>

<main class="article-page-wrapper">
    <div class="content-grid">
        <div class="main-column">
            <article class="article-card">

                <div class="article-body">
                    <?= $article['content'] ?>
                </div>

                <div style="margin-top: 3rem; border-top: 1px solid var(--border-color); padding-top: 2rem;">
                    <?php if (!empty($article['tags'])): ?>
                        <div class="article-tags-list">
                            <?php foreach (explode(',', $article['tags']) as $tag): ?>
                                <a href="#" class="article-tag">#<?= trim(htmlspecialchars($tag)) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="action-row">
                        <button id="btnLike" class="btn-act <?= $is_liked ? 'active' : '' ?>" onclick="handleAction('like')">
                            <i class="<?= $is_liked ? 'fas' : 'far' ?> fa-heart"></i>
                            <span id="likeCount"><?= $article['like_count'] ?></span> Suka
                        </button>
                        <button id="btnFav" class="btn-act <?= $is_favorited ? 'active' : '' ?>" onclick="handleAction('favorite')">
                            <i class="<?= $is_favorited ? 'fas' : 'far' ?> fa-bookmark"></i>
                            <span id="favText"><?= $is_favorited ? 'Tersimpan' : 'Simpan' ?></span>
                        </button>
                        <button class="btn-act" onclick="copyLink()">
                            <i class="fas fa-share-alt"></i> Bagikan
                        </button>
                    </div>
                </div>

                <div class="author-box">
                    <?php
                    // --- 1. SIAPKAN DATA ---
                    // Ambil nama author (Fallback ke 'Admin' jika kosong)
                    $aName = !empty($authorName) ? $authorName : ($article['author_name'] ?? 'Admin');

                    // Default Avatar (Inisial Huruf) - Dipakai jika foto asli tidak ketemu
                    $fallbackAuth = 'https://ui-avatars.com/api/?name=' . urlencode($aName) . '&background=random&color=fff&size=128';

                    // --- 2. LOGIC CEK GAMBAR ---
                    $rawAuthImg = $article['author_avatar'] ?? '';
                    $finalAuthImg = $fallbackAuth; // Default awal

                    if (!empty($rawAuthImg)) {
                        // Ambil nama filenya saja (buang folder ../ yang tersimpan di DB)
                        $fName = basename($rawAuthImg);

                        // Tentukan lokasi folder yang benar
                        $targetAuthPath = 'uploads/avatars/' . $fName;

                        // Cek fisik: Apakah file ada di server?
                        if (file_exists($targetAuthPath)) {
                            $finalAuthImg = $targetAuthPath;
                        }
                    }
                    ?>

                    <img src="<?= htmlspecialchars($finalAuthImg) ?>"
                        class="author-img"
                        alt="<?= htmlspecialchars($aName) ?>"
                        onerror="this.onerror=null; this.src='<?= $fallbackAuth ?>';">

                    <div class="author-details">
                        <h4 style="margin:0 0 5px 0; color:var(--text-main);"><?= htmlspecialchars($aName) ?></h4>
                        <p style="margin:0; color:var(--text-muted); font-size:0.9rem;">
                            <?= !empty($article['author_bio']) ? htmlspecialchars($article['author_bio']) : 'Penulis konten di Wakanda Blog.' ?>
                        </p>
                    </div>
                </div>

                <div style="margin-top: 4rem;" id="comments">
                    <h3 style="margin-bottom: 2rem; color:var(--art-primary); font-size: 1.5rem; font-weight: 800;">Diskusi (<?= count($comments) ?>)</h3>

                    <?php if ($commentMsg): ?>
                        <div class="alert alert-success" style="background:#dcfce7; color:#166534; padding:1rem; border-radius:8px; margin-bottom:1rem;">
                            <?= $commentMsg ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($commentError): ?>
                        <div class="alert alert-danger" style="background:#fee2e2; color:#991b1b; padding:1rem; border-radius:8px; margin-bottom:1rem;">
                            <?= $commentError ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($isCommentsEnabled): ?>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="comment-form-card">
                                <form method="POST" action="" style="margin-bottom: 2rem;">
                                    <input type="hidden" name="submit_comment" value="1">
                                    <textarea name="content" style="width:100%; padding:1rem; border-radius:12px; border:2px solid var(--border-color); background:var(--bg-body); color:var(--text-main);" rows="3" placeholder="Tulis komentar..." required></textarea>
                                    <button type="submit" class="btn-act active" style="margin-top:10px; border:none;">Kirim</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div style="padding:2rem; background:var(--bg-body); text-align:center; border-radius:12px; border:1px solid var(--border-color); color:var(--text-muted);">
                                Silakan <a href="login_user.php" style="color:var(--art-primary); font-weight:bold;">Login</a> untuk berkomentar.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div style="display:flex; flex-direction:column; gap:1.5rem;">
                        <?php if (empty($comments)): ?>
                            <p style="text-align:center; color:var(--text-muted); padding: 2rem;">Belum ada komentar.</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comm):
                                // 1. LOGIC NAMA
                                $cName = !empty($comm['full_name']) ? $comm['full_name'] : (!empty($comm['username']) ? $comm['username'] : 'User');

                                // 2. LOGIC AVATAR (PATH DIPERBAIKI)
                                $rawAvatar = $comm['avatar'] ?? '';

                                // Default: Pakai Inisial dulu
                                $finalAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($cName) . '&background=random&color=fff&size=128';

                                if (!empty($rawAvatar)) {
                                    // Ambil nama filenya saja (buang path lama ../ dll)
                                    $filenameOnly = basename($rawAvatar);

                                    // Tentukan lokasi target (SUDAH DIPERBAIKI KE 'avatars')
                                    $targetPath = 'uploads/avatars/' . $filenameOnly;

                                    // Cek fisik file di server
                                    if (file_exists($targetPath)) {
                                        $finalAvatar = $targetPath; // Jika ada, pakai foto ini
                                    }
                                }
                            ?>
                                <div class="comment-item" style="display: flex; gap: 15px; margin-bottom: 20px; align-items: flex-start;">

                                    <div style="flex-shrink:0; width:50px; height:50px;">
                                        <img src="<?= htmlspecialchars($finalAvatar) ?>"
                                            alt="<?= htmlspecialchars($cName) ?>"
                                            style="width:100%; height:100%; object-fit:cover; border-radius:50%; border: 1px solid #ddd;"
                                            onerror="this.onerror=null; this.src='<?= $defaultAvatar ?>';">
                                    </div>

                                    <div class="comment-bubble" style="flex-grow: 1;">
                                        <div style="display:flex; justify-content:space-between; margin-bottom:5px;">
                                            <strong style="color:var(--text-main); font-size: 1rem;"><?= htmlspecialchars($cName) ?></strong>
                                            <small style="color:var(--text-muted);"><?= date('d M, H:i', strtotime($comm['created_at'])) ?></small>
                                        </div>
                                        <p style="margin:0; font-size:1rem; color:var(--text-main); line-height: 1.6;">
                                            <?= nl2br(htmlspecialchars($comm['content'])) ?>
                                        </p>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </article>
        </div>

        <aside class="sidebar-column">
            <div class="sidebar-sticky">
                <div class="sidebar-card">
                    <h4 style="margin-bottom:1.5rem; color:var(--text-main); border-bottom:2px solid var(--art-primary); padding-bottom:10px; display:inline-block; font-weight: 800;">Baca Selanjutnya</h4>

                    <?php if (empty($related_articles)): ?>
                        <p style="color:var(--text-muted);">Tidak ada artikel terkait.</p>
                    <?php else: ?>
                        <div style="display:flex; flex-direction:column; gap:15px;">
                            <?php foreach ($related_articles as $rel):
                                // AMBIL PATH GAMBAR DARI DATABASE
                                $relImg = $rel['featured_image'] ?? '';

                                // FIX: Hapus logika yang memaksa menambah '/' di depan path.
                                // Database kamu menyimpan path 'uploads/articles/...', jadi biarkan relatif.
                            ?>
                                <a href="article.php?slug=<?= htmlspecialchars($rel['slug']) ?>" class="related-item">
                                    <?php if (!empty($relImg)): ?>
                                        <img src="<?= htmlspecialchars($relImg) ?>" class="related-thumb" alt="<?= htmlspecialchars($rel['title']) ?>">
                                    <?php else: ?>
                                        <div class="related-thumb" style="display:flex; align-items:center; justify-content:center; color:#555;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>

                                    <div class="related-info">
                                        <h5><?= htmlspecialchars($rel['title']) ?></h5>
                                        <span style="font-size:0.8rem; color:var(--text-muted);">
                                            <?= date('d M Y', strtotime($rel['created_at'])) ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</main>

<script>
    // 1. SCROLL PROGRESS & BACK TO TOP
    window.addEventListener('scroll', () => {
        const scroll = document.documentElement.scrollTop;
        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        document.getElementById("scrollProgress").style.width = (scroll / height) * 100 + "%";

        const btn = document.getElementById("backToTop");
        if (scroll > 300) btn.style.opacity = "1";
        else btn.style.opacity = "0";
    });

    // 2. ACTION HANDLERS (Like/Fav)
    function handleAction(type) {
        const userId = <?= json_encode($user_id) ?>;
        const articleId = <?= $article_id ?>;

        if (!userId) {
            alert("Fitur ini eksklusif untuk member. Silakan login.");
            window.location.href = 'login_user.php';
            return;
        }

        const btn = type === 'like' ? document.getElementById('btnLike') : document.getElementById('btnFav');
        const countSpan = type === 'like' ? document.getElementById('likeCount') : null;
        const favText = document.getElementById('favText');
        const icon = btn.querySelector('i');

        // Optimistic Update
        const isActive = btn.classList.toggle('active');

        if (type === 'like') {
            let currentCount = parseInt(countSpan.innerText);
            countSpan.innerText = isActive ? currentCount + 1 : Math.max(0, currentCount - 1);
            icon.className = isActive ? 'fas fa-heart' : 'far fa-heart';
        } else {
            favText.innerText = isActive ? 'Tersimpan' : 'Simpan';
            icon.className = isActive ? 'fas fa-bookmark' : 'far fa-bookmark';
        }

        // Server Request
        const formData = new FormData();
        formData.append('article_id', articleId);
        formData.append('action', type);

        fetch('handle_article_action.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    btn.classList.toggle('active');
                    alert('Gagal: ' + data.message);
                }
            });
    }

    // 3. COPY LINK
    function copyLink() {
        navigator.clipboard.writeText(window.location.href);
        const btn = event.currentTarget;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Tersalin';
        setTimeout(() => {
            btn.innerHTML = originalHtml;
        }, 2000);
    }

    // 4. ESTIMATED READING TIME (Fixed)
    document.addEventListener("DOMContentLoaded", function() {
        const articleBody = document.querySelector('.article-body');
        const timeBadge = document.getElementById('readingTime');

        if (articleBody && timeBadge) {
            // Calculate words based on text content
            const text = articleBody.innerText || articleBody.textContent;
            const wordCount = text.trim().split(/\s+/).length;

            // Standard reading speed: 200 words/minute
            // Ensure at least 1 min
            const readingTime = Math.max(1, Math.ceil(wordCount / 200));

            timeBadge.textContent = readingTime + ' min read';
        }
    });
</script>

<?php /* PRESERVE_LINE_2001 */ ?><?php /* PRESERVE_LINE_2002 */ ?><?php /* PRESERVE_LINE_2003 */ ?>
<?php /* PRESERVE_LINE_2004 */ ?><?php /* PRESERVE_LINE_2005 */ ?><?php /* PRESERVE_LINE_2006 */ ?>
<?php /* PRESERVE_LINE_2007 */ ?><?php /* PRESERVE_LINE_2008 */ ?><?php /* PRESERVE_LINE_2009 */ ?>
<?php /* PRESERVE_LINE_2010 */ ?>

<?php require_once 'partials/footer.php'; ?>