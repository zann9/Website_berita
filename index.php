<?php
// =========================================================
// FILE: index.php
// UPDATE: FIXED FATAL ERROR (REMOVED DUPLICATE FUNCTION)
// =========================================================

require_once 'config.php';

$pageTitle = 'Home';
$pageDescription = 'Welcome to Wakanda Blog';
require_once 'partials/header.php';

$db = getDB();

// 1. DATA FETCHING
// =========================================================

// Get featured articles (With Comment Count)
$stmt = $db->prepare('
    SELECT a.*, 
           u.username, 
           u.full_name, 
           u.avatar as author_avatar,
           c.name as category_name, 
           c.slug as category_slug,
           c.color as category_color,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) as comment_count,
           (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.is_published = 1 AND a.is_featured = 1 
    ORDER BY a.created_at DESC LIMIT 3
');
$stmt->execute();
$featured_articles = $stmt->fetchAll();

// Get recent articles (With Comment Count)
$stmt = $db->prepare('
    SELECT a.*, 
           u.username, 
           u.full_name, 
           u.avatar as author_avatar,
           c.name as category_name, 
           c.slug as category_slug,
           c.color as category_color,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) as comment_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.is_published = 1 
    ORDER BY a.created_at DESC LIMIT 9
');
$stmt->execute();
$recent_articles = $stmt->fetchAll();

// Get popular articles
$stmt = $db->prepare('
    SELECT a.*, 
           u.username, 
           u.full_name,
           c.name as category_name,
           c.slug as category_slug,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) as comment_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.is_published = 1 
    ORDER BY a.views DESC LIMIT 5
');
$stmt->execute();
$popular_articles = $stmt->fetchAll();

// Get categories
$stmt = $db->prepare('
    SELECT c.*, 
           COUNT(a.id) as article_count
    FROM categories c 
    LEFT JOIN articles a ON c.id = a.category_id AND a.is_published = 1
    WHERE c.is_active = 1
    GROUP BY c.id 
    ORDER BY c.sort_order, c.name
');
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<style>
    /* 1. ROOT VARIABLES (THEMING) */
    :root {
        /* Light Mode Palette */
        --bg-body: #ffffff;
        --bg-surface: #f8f9fa;
        --bg-card: #ffffff;
        --text-primary: #111827;
        --text-secondary: #4b5563;
        --text-muted: #9ca3af;

        /* Brand Colors */
        --brand-red: #D32F2F;
        --brand-red-hover: #b71c1c;
        --brand-red-soft: rgba(211, 47, 47, 0.08);

        /* Gold Accent for Featured */
        --brand-gold: #FFD700;
        --brand-gold-dark: #FF8C00;

        /* Accents */
        --border-color: #e5e7eb;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);

        /* Layout */
        --radius-lg: 16px;
        --radius-md: 12px;
        --radius-sm: 8px;
        --container-max: 1280px;
    }

    /* Dark Mode Palette */
    [data-theme="dark"] {
        --bg-body: #0a0a0a;
        --bg-surface: #121212;
        --bg-card: #18181b;
        --text-primary: #f9fafb;
        --text-secondary: #d1d5db;
        --text-muted: #6b7280;

        --brand-red: #ff5252;
        --brand-red-hover: #ff867f;
        --brand-red-soft: rgba(255, 82, 82, 0.15);

        --border-color: #27272a;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.5);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.5);
        --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
    }

    /* 2. BASE RESET & TYPOGRAPHY */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        background-color: var(--bg-body);
        color: var(--text-primary);
        font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
        line-height: 1.6;
        transition: background-color 0.4s ease, color 0.4s ease;
        overflow-x: hidden;
    }

    a {
        text-decoration: none;
        color: inherit;
        transition: 0.2s ease;
    }

    ul {
        list-style: none;
    }

    img {
        max-width: 100%;
        display: block;
    }

    /* 3. LAYOUT UTILITIES */
    .lux-container {
        max-width: var(--container-max);
        margin: 0 auto;
        padding: 0 1.5rem;
    }

    .section-spacing {
        padding: 4rem 0;
    }

    /* 4. HERO SECTION */
    .hero-modern {
        position: relative;
        padding: 6rem 0 4rem;
        background: var(--bg-surface);
        border-bottom: 1px solid var(--border-color);
        z-index: 10;
    }

    .hero-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 3rem;
        align-items: center;
        text-align: center;
        max-width: 800px;
        margin: 0 auto;
        position: relative;
        z-index: 20;
    }

    .hero-badge {
        display: inline-block;
        padding: 6px 16px;
        background: var(--brand-red-soft);
        color: var(--brand-red);
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 1.5rem;
        animation: fadeInDown 0.8s ease;
    }

    .hero-title {
        font-size: 3.5rem;
        font-weight: 900;
        line-height: 1.1;
        margin-bottom: 1.5rem;
        background: linear-gradient(135deg, var(--text-primary) 30%, var(--text-muted) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        animation: fadeInUp 0.8s ease 0.2s backwards;
    }

    .hero-desc {
        font-size: 1.25rem;
        color: var(--text-secondary);
        margin-bottom: 2.5rem;
        animation: fadeInUp 0.8s ease 0.4s backwards;
    }

    /* 5. SEARCH BAR (FIXED Z-INDEX) */
    .search-wrapper-modern {
        position: relative;
        max-width: 600px;
        margin: 0 auto;
        animation: fadeInUp 0.8s ease 0.6s backwards;
        z-index: 9999;
    }


    .query-form {
        position: relative;
        width: 100%;
        z-index: 10000;
    }

    .query-wrapper {
        display: flex;
        align-items: center;
        background: var(--bg-card);
        border: 2px solid var(--border-color);
        border-radius: 50px;
        padding: 6px;
        box-shadow: var(--shadow-md);
        transition: all 0.3s ease;
    }

    .query-wrapper:focus-within {
        border-color: var(--brand-red);
        box-shadow: 0 0 0 4px var(--brand-red-soft);
    }

    .query-input {
        flex: 1;
        border: none;
        background: transparent;
        padding: 12px 24px;
        font-size: 1.1rem;
        color: var(--text-primary);
        outline: none;
        width: 100%;
    }

    .query-results {
        position: absolute;
        top: 110%;
        left: 0;
        width: 100%;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        max-height: 400px;
        overflow-y: auto;
        z-index: 10001;
        display: none;
        padding: 10px;
        animation: fadeIn 0.2s ease;
    }

    .search-result-item {
        display: block;
        padding: 12px 16px;
        border-radius: 8px;
        color: var(--text-primary);
        transition: 0.2s;
        border-bottom: 1px solid var(--border-color);
        background: var(--bg-card);
    }

    .search-result-item:last-child {
        border-bottom: none;
    }

    .search-result-item:hover {
        background-color: var(--bg-surface);
        transform: translateX(5px);
    }

    .result-title {
        font-weight: 700;
        font-size: 1rem;
        color: var(--text-primary);
    }

    .result-excerpt {
        font-size: 0.85rem;
        color: var(--text-secondary);
        margin-top: 4px;
    }

    .result-meta {
        font-size: 0.75rem;
        color: var(--text-muted);
        margin-top: 6px;
        display: flex;
        gap: 10px;
    }

    /* 6. BUTTONS */
    .btn-group-hero {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 2rem;
        animation: fadeInUp 0.8s ease 0.8s backwards;
    }

    .btn-modern {
        padding: 12px 28px;
        border-radius: 50px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: none;
        font-size: 1rem;
    }

    .btn-filled {
        background: var(--brand-red);
        color: #fff;
        box-shadow: 0 4px 12px var(--brand-red-soft);
    }

    .btn-filled:hover {
        background: var(--brand-red-hover);
        transform: translateY(-2px);
        box-shadow: 0 8px 16px var(--brand-red-soft);
    }

    .btn-outlined {
        background: transparent;
        border: 2px solid var(--border-color);
        color: var(--text-primary);
    }

    .btn-outlined:hover {
        border-color: var(--brand-red);
        color: var(--brand-red);
        background: var(--brand-red-soft);
    }

    /* 7. FEATURED SECTION (GRID) */
    .featured-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 2rem;
        margin-top: 3rem;
    }

    .card-premium {
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        overflow: hidden;
        border: 1px solid var(--border-color);
        transition: all 0.4s ease;
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
        z-index: 1;
    }

    .card-premium:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-xl);
        border-color: var(--brand-red-soft);
        z-index: 2;
    }

    .card-img-wrap {
        position: relative;
        height: 240px;
        overflow: hidden;
    }

    .card-img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .card-premium:hover .card-img-wrap img {
        transform: scale(1.08);
    }

    .card-badge {
        position: absolute;
        top: 16px;
        left: 16px;
        background: var(--bg-card);
        color: var(--brand-red);
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        box-shadow: var(--shadow-sm);
        z-index: 2;
    }

    /* BADGE UNGGULAN GOLD */
    .badge-premium-gold {
        position: absolute;
        top: 16px;
        right: 16px;
        background: linear-gradient(135deg, var(--brand-gold), var(--brand-gold-dark));
        color: #000;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .card-body {
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 800;
        margin-bottom: 0.75rem;
        line-height: 1.4;
    }

    .card-title a {
        color: var(--text-primary);
        background: linear-gradient(to right, var(--text-primary), var(--text-primary)),
            linear-gradient(to right, var(--brand-red), var(--brand-red));
        background-size: 100% 2px, 0 2px;
        background-position: 100% 100%, 0 100%;
        background-repeat: no-repeat;
        transition: background-size 0.4s;
    }

    .card-premium:hover .card-title a {
        background-size: 0 2px, 100% 2px;
        color: var(--brand-red);
    }

    .card-text {
        font-size: 0.95rem;
        color: var(--text-secondary);
        margin-bottom: 1.5rem;
        flex-grow: 1;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .card-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 1rem;
        border-top: 1px solid var(--border-color);
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    .meta-author {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .author-avatar-sm {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }

    .author-initials-sm {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--brand-red);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.75rem;
    }

    /* 8. MAIN CONTENT LAYOUT (SIDEBAR + CONTENT) */
    .page-grid {
        display: grid;
        grid-template-columns: 1fr 320px;
        gap: 3rem;
        align-items: start;
        margin-top: 2rem;
    }

    /* 9. SIDEBAR WIDGETS */
    .widget-box {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .widget-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--text-primary);
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .widget-title i {
        color: var(--brand-red);
    }

    /* Ranked List (Popular) */
    .ranked-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        padding: 0.75rem;
        border-radius: var(--radius-sm);
        transition: 0.2s;
    }

    .ranked-item:hover {
        background: var(--bg-surface);
    }

    .rank-num {
        font-size: 1.5rem;
        font-weight: 900;
        color: var(--brand-red);
        opacity: 0.5;
        width: 30px;
        text-align: center;
    }

    .rank-info h5 {
        font-size: 0.95rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: var(--text-primary);
    }

    .rank-meta {
        font-size: 0.75rem;
        color: var(--text-muted);
    }

    /* Category List */
    .cat-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-secondary);
        font-weight: 500;
    }

    .cat-item:hover {
        color: var(--brand-red);
        padding-left: 5px;
    }

    .cat-count {
        background: var(--bg-surface);
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
    }

    /* 10. RECENT ARTICLES LIST */
    .recent-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 2rem;
    }

    /* Horizontal Card for Recent */
    .card-horizontal {
        display: flex;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        overflow: hidden;
        transition: 0.3s ease;
    }

    .card-horizontal:hover {
        transform: translateX(8px);
        border-color: var(--brand-red);
    }

    .horizontal-img {
        width: 240px;
        position: relative;
    }

    .horizontal-img img {
        height: 100%;
        width: 100%;
        object-fit: cover;
    }

    .horizontal-body {
        padding: 1.5rem;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    /* 11. ANIMATIONS */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeInDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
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

    /* 12. RESPONSIVE MEDIA QUERIES */
    @media (max-width: 992px) {
        .page-grid {
            grid-template-columns: 1fr;
        }

        .hero-title {
            font-size: 2.5rem;
        }
    }

    @media (max-width: 768px) {
        .featured-grid {
            grid-template-columns: 1fr;
        }

        .card-horizontal {
            flex-direction: column;
        }

        .horizontal-img {
            width: 100%;
            height: 200px;
        }

        .hero-title {
            font-size: 2rem;
        }
    }
</style>

<section class="hero-modern">
    <div class="lux-container">
        <div class="hero-grid">
            <div>
                <span class="hero-badge">Premium Content</span>
                <h1 class="hero-title">Selamat Datang di <br> <?php echo SITE_NAME; ?></h1>
                <p class="hero-desc">
                    Temukan artikel menarik, tutorial terbaru, dan inspirasi dari komunitas kami.
                    Bergabunglah untuk akses penuh.
                </p>

                <div class="search-wrapper-modern">
                    <form id="searchForm" class="query-form">
                        <div class="query-wrapper">
                            <input type="text"
                                id="searchInput"
                                class="query-input"
                                placeholder="Cari artikel, tutorial, atau topik menarik..."
                                autocomplete="off">
                            <button type="submit" class="search-btn" style="background:none; border:none; color:var(--brand-red); font-size:1.2rem; cursor:pointer; padding-right:15px;">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                    <div id="searchResults" class="query-results"></div>
                </div>

                <div class="btn-group-hero">
                    <?php if (!isLoggedIn()): ?>
                        <a href="login_user.php" class="btn-modern btn-filled">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="register.php" class="btn-modern btn-outlined">
                            <i class="fas fa-user-plus"></i> Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="lux-container">

    <?php if (!empty($featured_articles)): ?>
        <section class="section-spacing">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                <h2 style="font-size:2rem; font-weight:800; color:var(--text-primary);">
                    <span style="color:var(--brand-red);">#</span> Unggulan
                </h2>
                <a href="articles.php?featured=all" class="link-btn" style="font-weight:700; color:var(--brand-red);">
                    Lihat Semua <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="featured-grid">
                <?php foreach ($featured_articles as $index => $article):
                    // Logic preserved: Extract image
                    $thumbnail = $article['featured_image'];
                    if (!$thumbnail && preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $article['content'], $image_match)) {
                        $thumbnail = $image_match['src'];
                    }
                    // Animasi stagger
                    $delay = $index * 0.1;

                    // Hitung durasi baca otomatis
                    $readingTime = calculateReadingTime($article['content']);
                ?>
                    <article class="card-premium" style="animation: fadeInUp 0.6s ease <?php echo $delay; ?>s backwards;">
                        <div class="card-img-wrap">
                            <div class="badge-premium-gold">
                                <i class="fas fa-crown"></i> Unggulan
                            </div>

                            <?php if ($thumbnail): ?>
                                <img src="<?php echo htmlspecialchars($thumbnail); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" loading="lazy">
                            <?php else: ?>
                                <div style="width:100%; height:100%; background:var(--bg-surface); display:flex; align-items:center; justify-content:center; color:var(--text-muted);">
                                    <i class="fas fa-image fa-3x"></i>
                                </div>
                            <?php endif; ?>

                            <?php if ($article['category_name']): ?>
                                <a href="category.php?slug=<?php echo htmlspecialchars($article['category_slug']); ?>"
                                    class="card-badge"
                                    style="color: <?php echo $article['category_color'] ?: '#D32F2F'; ?>">
                                    <?php echo htmlspecialchars($article['category_name']); ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h3 class="card-title">
                                <a href="article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </h3>

                            <div class="card-text">
                                <?php
                                $excerpt = strip_tags($article['content']);
                                echo htmlspecialchars(substr($excerpt, 0, 120)) . (strlen($excerpt) > 120 ? '...' : '');
                                ?>
                            </div>

                            <div class="card-meta">
                                <div class="meta-author">
                                    <?php
                                    // --- 1. Siapkan Nama ---
                                    $aName = !empty($article['full_name']) ? $article['full_name'] : ($article['username'] ?? 'User');

                                    // --- 2. Logic Cek Gambar (Anti-Broken) ---
                                    $rawAv = $article['author_avatar'] ?? '';
                                    $finalAv = '';
                                    $showImage = false;

                                    if (!empty($rawAv)) {
                                        // Bersihkan path (ambil nama file saja)
                                        $fName = basename($rawAv);

                                        // Tentukan lokasi folder yang benar
                                        $targetPath = 'uploads/avatars/' . $fName;

                                        // Cek fisik: Apakah file benar-benar ada di server?
                                        if (file_exists($targetPath)) {
                                            $finalAv = $targetPath;
                                            $showImage = true;
                                        }
                                    }
                                    ?>

                                    <?php if ($showImage): ?>
                                        <img src="<?= htmlspecialchars($finalAv) ?>" class="author-avatar-sm" alt="<?= htmlspecialchars($aName) ?>">
                                    <?php else: ?>
                                        <div class="author-initials-sm">
                                            <?= strtoupper(substr($aName, 0, 2)) ?>
                                        </div>
                                    <?php endif; ?>

                                    <span><?= htmlspecialchars($aName) ?></span>
                                </div>
                                <div style="display:flex; gap:12px; align-items:center;">
                                    <span><i class="far fa-clock"></i> <?php echo $readingTime; ?>m</span>
                                    <span><i class="far fa-comment"></i> <?php echo $article['comment_count']; ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="page-grid">

        <div class="primary-col">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; border-bottom:1px solid var(--border-color); padding-bottom:1rem;">
                <h2 style="font-size:1.75rem; font-weight:800;">Terbaru</h2>
                <a href="articles.php" style="font-weight:600; font-size:0.9rem; color:var(--text-secondary);">Arsip <i class="fas fa-archive"></i></a>
            </div>

            <div class="recent-grid">
                <?php foreach ($recent_articles as $article):
                    $thumbnail = $article['featured_image'];
                    if (!$thumbnail && preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $article['content'], $image_match)) {
                        $thumbnail = $image_match['src'];
                    }
                    $readingTime = calculateReadingTime($article['content']);
                ?>
                    <article class="card-horizontal">
                        <div class="horizontal-img">
                            <?php if ($thumbnail): ?>
                                <img src="<?php echo htmlspecialchars($thumbnail); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" loading="lazy">
                            <?php else: ?>
                                <div style="width:100%; height:100%; background:var(--bg-surface); display:flex; align-items:center; justify-content:center;">
                                    <i class="fas fa-file-alt fa-2x" style="color:var(--text-muted);"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="horizontal-body">
                            <?php if ($article['category_name']): ?>
                                <div style="margin-bottom:8px;">
                                    <a href="category.php?slug=<?php echo htmlspecialchars($article['category_slug']); ?>"
                                        style="font-size:0.8rem; font-weight:700; color:var(--brand-red); text-transform:uppercase;">
                                        <?php echo htmlspecialchars($article['category_name']); ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <h3 style="font-size:1.3rem; font-weight:800; margin-bottom:10px; line-height:1.3;">
                                <a href="article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" style="color:var(--text-primary);">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </h3>

                            <p style="color:var(--text-secondary); font-size:0.95rem; margin-bottom:1rem;">
                                <?php
                                $excerpt = strip_tags($article['content']);
                                echo htmlspecialchars(substr($excerpt, 0, 100)) . '...';
                                ?>
                            </p>

                            <div style="font-size:0.8rem; color:var(--text-muted); display:flex; gap:15px; align-items:center;">
                                <span><i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($article['created_at'])); ?></span>
                                <span><i class="far fa-eye"></i> <?php echo number_format($article['views']); ?></span>
                                <span><i class="far fa-clock"></i> <?php echo $readingTime; ?>m</span>
                                <span><i class="far fa-comment"></i> <?php echo $article['comment_count']; ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="sidebar-col">

            <div class="widget-box">
                <h4 class="widget-title"><i class="fas fa-fire"></i> Trending Now</h4>
                <div class="ranked-list">
                    <?php if (!empty($popular_articles)): ?>
                        <?php foreach ($popular_articles as $index => $article): ?>
                            <a href="article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" class="ranked-item">
                                <div class="rank-num"><?php echo $index + 1; ?></div>
                                <div class="rank-info">
                                    <h5><?php echo htmlspecialchars($article['title']); ?></h5>
                                    <div class="rank-meta">
                                        <?php echo htmlspecialchars($article['category_name']); ?> &bull;
                                        <?php echo number_format($article['views']); ?> views &bull;
                                        <i class="far fa-comment"></i> <?php echo $article['comment_count']; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color:var(--text-muted);">Belum ada data.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="widget-box">
                <h4 class="widget-title"><i class="fas fa-tags"></i> Topik</h4>
                <div class="group-list">
                    <?php foreach ($categories as $category): ?>
                        <a href="#?slug=<?php echo htmlspecialchars($category['slug']); ?>" class="cat-item">
                            <span><?php echo htmlspecialchars($category['name']); ?></span>
                            <span class="cat-count"><?php echo $category['article_count']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="widget-box" style="background: linear-gradient(135deg, var(--brand-red), #000); color:white; border:none;">
                <h4 class="widget-title" style="color:white; border-color:rgba(255,255,255,0.2);"><i class="fas fa-paper-plane"></i> Subscribe</h4>
                <p style="font-size:0.9rem; margin-bottom:1rem; opacity:0.9;">Dapatkan artikel terbaru di inbox Anda.</p>
                <form class="subscription-form">
                    <div style="display:flex; gap:5px;">
                        <input type="email" placeholder="Email.." style="flex:1; padding:10px; border-radius:8px; border:none; outline:none;">
                        <button type="submit" style="background:white; color:var(--brand-red); border:none; border-radius:8px; width:40px; cursor:pointer;">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </div>

        </aside>

    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // 1. THEME ENGINE (Dark/Light Logic)
        const themeToggle = document.getElementById('theme-toggle');
        const icon = themeToggle ? themeToggle.querySelector('i') : null;

        // Cek LocalStorage
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            if (icon) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
        }

        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                const current = document.documentElement.getAttribute('data-theme');
                const target = current === 'dark' ? 'light' : 'dark';

                document.documentElement.setAttribute('data-theme', target);
                localStorage.setItem('theme', target);

                if (icon) {
                    if (target === 'dark') {
                        icon.classList.remove('fa-moon');
                        icon.classList.add('fa-sun');
                    } else {
                        icon.classList.remove('fa-sun');
                        icon.classList.add('fa-moon');
                    }
                }
            });
        }

        // 2. LIVE SEARCH LOGIC (PRESERVED 100%)
        initializeSearch();

        // 3. NEWSLETTER LOGIC (PRESERVED)
        const newsletterForm = document.querySelector('.subscription-form');
        if (newsletterForm) {
            newsletterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                alert('Terima kasih telah berlangganan!');
                this.reset();
            });
        }
    });

    // --- PRESERVED LIVE SEARCH FUNCTIONS ---
    function initializeSearch() {
        const searchInput = document.getElementById('searchInput');
        const searchForm = document.getElementById('searchForm');
        const searchResults = document.getElementById('searchResults');

        let searchTimeout;
        let currentSearchTerm = '';

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.trim();
            if (searchTerm === currentSearchTerm) return;
            currentSearchTerm = searchTerm;
            clearTimeout(searchTimeout);

            if (searchTerm.length === 0) {
                searchResults.style.display = 'none';
                return;
            }

            searchResults.innerHTML = `
                <div class="search-loading">
                    <i class="fas fa-spinner fa-spin"></i> Mencari...
                </div>
            `;
            searchResults.style.display = 'block';

            searchTimeout = setTimeout(() => {
                performSearch(searchTerm);
            }, 300);
        });

        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchTerm = searchInput.value.trim();
            if (searchTerm.length > 0) {
                window.location.href = `articles.php?search=${encodeURIComponent(searchTerm)}`;
            }
        });

        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });

        function performSearch(searchTerm) {
            const formData = new FormData();
            formData.append('search', searchTerm);
            formData.append('action', 'live_search');

            fetch('ajax/search.php', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    displaySearchResults(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    searchResults.innerHTML = '<div class="no-results">Error occurred.</div>';
                });
        }

        function displaySearchResults(data) {
            const searchResults = document.getElementById('searchResults');
            if (!data.success || data.articles.length === 0) {
                searchResults.innerHTML = `
                    <div class="no-results">
                        Tidak ada hasil untuk "${currentSearchTerm}"
                    </div>
                `;
                return;
            }

            let html = '';
            data.articles.forEach(article => {
                // Formatting Text
                let excerpt = article.content || '';
                excerpt = excerpt.replace(/<[^>]*>/g, '').substring(0, 80) + '...';

                html += `
                    <a href="article.php?slug=${article.slug}" class="search-result-item">
                        <div class="result-title">${article.title}</div>
                        <div class="result-excerpt">${excerpt}</div>
                        <div class="result-meta">
                            <span><i class="far fa-eye"></i> ${article.views || 0}</span>
                        </div>
                    </a>
                `;
            });

            if (data.total > data.articles.length) {
                html += `
                    <a href="articles.php?search=${encodeURIComponent(currentSearchTerm)}" 
                       class="search-result-item" style="text-align:center; font-weight:bold; color:var(--brand-red);">
                        Lihat semua ${data.total} hasil
                    </a>
                `;
            }

            searchResults.innerHTML = html;
        }
    }
</script>

<?php require_once 'partials/footer.php'; ?>