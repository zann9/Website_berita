<?php
// =========================================================
// FILE: articles.php
// FIX: MENAMPILKAN JUMLAH LIKE & KOMEN DI CARD
// =========================================================

require_once 'config.php';

$pageTitle = 'Semua Artikel';
$pageDescription = 'Lihat semua artikel terbaru dan terpopuler di ' . SITE_NAME;
require_once 'partials/header.php';

// Error Reporting
error_reporting(0);

$db = getDB();

// ---------------------------------------------------------
// 1. FILTER LOGIC & PAGINATION (LOGIKA PHP UTUH)
// ---------------------------------------------------------

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$where_conditions = ['a.is_published = TRUE'];
$params = [];

if (!empty($search)) {
    $where_conditions[] = '(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)';
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $where_conditions[] = 'c.slug = ?';
    $params[] = $category;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

$order_by = '';
switch ($sort) {
    case 'popular':
        $order_by = 'a.views DESC, a.published_at DESC';
        break;
    case 'oldest':
        $order_by = 'a.published_at ASC, a.created_at ASC';
        break;
    case 'title':
        $order_by = 'a.title ASC';
        break;
    default:
        $order_by = 'a.published_at DESC, a.created_at DESC';
        break;
}

// Hitung Total Data (Untuk Pagination)
$count_query = "SELECT COUNT(*) as total FROM articles a LEFT JOIN categories c ON a.category_id = c.id {$where_clause}";
$stmt = $db->prepare($count_query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$total_articles = $stmt->fetch()['total'];

// Konfigurasi Pagination (10 Per Halaman)
$per_page = 10;
$total_pages = ceil($total_articles / $per_page);
$current_page = isset($_GET['page']) ? max(1, min($total_pages, intval($_GET['page']))) : 1;
if ($total_pages == 0) $current_page = 1;
$offset = ($current_page - 1) * $per_page;

// Query Artikel Utama
$query = "
    SELECT a.*, 
           u.username, u.full_name, u.avatar as author_avatar,
           c.name as category_name, c.slug as category_slug, c.color as category_color,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = TRUE) as comment_count,
           (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    {$where_clause}
    ORDER BY {$order_by}
    LIMIT ? OFFSET ?
";

$query_params = $params;
$query_params[] = (int)$per_page;
$query_params[] = (int)$offset;

$stmt = $db->prepare($query);
foreach ($query_params as $key => $value) {
    $stmt->bindValue($key + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$articles = $stmt->fetchAll();

// ---------------------------------------------------------
// 2. SIDEBAR DATA (PRESERVED)
// ---------------------------------------------------------

// Featured
$featured_query = "
    SELECT a.*, u.username, u.full_name, u.avatar as author_avatar,
           c.name as category_name, c.slug as category_slug, c.color as category_color,
           (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = TRUE) as comment_count,
           (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count
    FROM articles a 
    LEFT JOIN users u ON a.author_id = u.id 
    LEFT JOIN categories c ON a.category_id = c.id 
    WHERE a.is_published = TRUE AND a.is_featured = TRUE 
    ORDER BY a.published_at DESC LIMIT 4
";
$stmt = $db->prepare($featured_query);
$stmt->execute();
$featured_articles = $stmt->fetchAll();

// Popular
$stmt = $db->prepare('SELECT a.*, c.name as category_name, c.slug as category_slug, (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = TRUE) as comment_count FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE a.is_published = TRUE ORDER BY a.views DESC LIMIT 5');
$stmt->execute();
$popular_articles = $stmt->fetchAll();

// Categories
$stmt = $db->prepare('SELECT c.*, COUNT(a.id) as article_count FROM categories c LEFT JOIN articles a ON c.id = a.category_id AND a.is_published = TRUE WHERE c.is_active = TRUE GROUP BY c.id ORDER BY c.sort_order, c.name');
$stmt->execute();
$categories = $stmt->fetchAll();

// Stats
$stmt = $db->prepare('SELECT COUNT(*) as total_articles, SUM(views) as total_views FROM articles WHERE is_published = TRUE');
$stmt->execute();
$stats = $stmt->fetch();

// Helper Reading Time
if (!function_exists('calculateReadingTime')) {
    function calculateReadingTime($content)
    {
        $word_count = str_word_count(strip_tags($content));
        $m = ceil($word_count / 200);
        return $m < 1 ? 1 : $m;
    }
}
?>

<style>
    /* VARIABLES */
    :root {
        --bg-body: #ffffff;
        --bg-surface: #f8f9fa;
        --bg-card: #ffffff;
        --text-primary: #111827;
        --text-secondary: #4b5563;
        --text-muted: #9ca3af;
        --border-color: #e5e7eb;
        --brand-red: #D32F2F;
        --brand-red-hover: #b71c1c;
        --brand-red-soft: rgba(211, 47, 47, 0.08);
        --brand-gold: #FFD700;
        --brand-gold-dark: #FF8C00;
        --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --radius-lg: 16px;
        --radius-md: 12px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    [data-theme="dark"] {
        --bg-body: #0a0a0a;
        --bg-surface: #121212;
        --bg-card: #1e1e24;
        --text-primary: #f9fafb;
        --text-secondary: #d1d5db;
        --text-muted: #6b7280;
        --border-color: #2d2d35;
        --brand-red: #ff5252;
        --brand-red-hover: #ff867f;
        --brand-red-soft: rgba(255, 82, 82, 0.15);
        --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.5);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.5);
    }

    /* GLOBAL RESET & ANTI-OVERFLOW */
    html {
        overflow-x: hidden;
        width: 100vw;
    }

    body {
        width: 100%;
        max-width: 100vw;
        overflow-x: hidden;
        /* Mencegah scroll horizontal */
        margin: 0;
        padding: 0;
        font-family: 'Plus Jakarta Sans', sans-serif;
        background-color: var(--bg-body);
        color: var(--text-primary);
        line-height: 1.6;
        transition: background-color 0.4s ease, color 0.4s ease;
    }

    /* Wajib: Box Sizing */
    *,
    *::before,
    *::after {
        box-sizing: border-box;
        min-width: 0;
    }

    a {
        text-decoration: none;
        color: inherit;
        transition: var(--transition);
    }

    img {
        max-width: 100%;
        height: auto;
        display: block;
    }

    /* CONTAINER UTAMA */
    .modern-container {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1.25rem;
    }

    /* HEADER */
    .page-header {
        text-align: center;
        padding: 2.5rem 0 2rem;
        margin-bottom: 2rem;
        border-bottom: 1px solid var(--border-color);
        width: 100%;
    }

    .page-title {
        font-size: clamp(1.75rem, 5vw, 2.5rem);
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, var(--text-primary), var(--text-secondary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1.2;
    }

    /* FILTER BAR */
    .filter-wrapper {
        background: var(--bg-card);
        padding: 1rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 2rem;
        width: 100%;
    }

    .filter-item {
        flex: 1 1 200px;
        width: 100%;
        position: relative;
    }

    .search-input,
    .select-input {
        width: 100%;
        padding: 0.8rem 1rem 0.8rem 2.5rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        background: var(--bg-surface);
        color: var(--text-primary);
        font-size: 0.95rem;
        height: 50px;
        appearance: none;
    }

    .select-input {
        padding-left: 1rem;
        background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%239ca3af%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
        background-repeat: no-repeat;
        background-position: right 1rem center;
        background-size: 0.65em auto;
    }

    .search-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        pointer-events: none;
    }

    /* LIVE SEARCH */
    .query-results {
        position: absolute;
        top: 105%;
        left: 0;
        width: 100%;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        box-shadow: var(--shadow-lg);
        max-height: 300px;
        overflow-y: auto;
        z-index: 999;
        display: none;
        box-sizing: border-box;
    }

    .search-result-item {
        display: block;
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-primary);
        font-size: 0.95rem;
    }

    .search-result-item:hover {
        background: var(--bg-surface);
    }

    /* LAYOUT GRID */
    .main-layout {
        display: grid;
        grid-template-columns: 1fr 300px;
        gap: 2.5rem;
        padding-bottom: 4rem;
        margin-top: 2rem;
    }

    .articles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        width: 100%;
    }

    /* CARD DESIGN */
    .card {
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border-color);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: var(--transition);
        height: 100%;
        position: relative;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
        border-color: var(--brand-red-soft);
    }

    .card-thumb {
        position: relative;
        height: 200px;
        overflow: hidden;
        background: var(--bg-surface);
    }

    .card-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .card:hover .card-thumb img {
        transform: scale(1.08);
    }

    .card-badge {
        position: absolute;
        top: 12px;
        left: 12px;
        background: var(--bg-card);
        color: var(--brand-red);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        box-shadow: var(--shadow-sm);
        z-index: 2;
        max-width: 85%;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .gold-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        background: linear-gradient(135deg, var(--brand-gold), var(--brand-gold-dark));
        color: #000;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 800;
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 4px;
        box-shadow: var(--shadow-sm);
    }

    .card-content {
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-meta {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .card-title {
        font-size: 1.15rem;
        font-weight: 700;
        margin-bottom: 0.75rem;
        line-height: 1.4;
        word-wrap: break-word;
    }

    .card-title a:hover {
        color: var(--brand-red);
    }

    .card-excerpt {
        font-size: 0.9rem;
        color: var(--text-secondary);
        flex-grow: 1;
        margin-bottom: 1.5rem;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .card-footer {
        padding-top: 0.8rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.8rem;
        color: var(--text-muted);
    }

    .author-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        max-width: 50%;
    }

    .author-wrap span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .author-av {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
    }

    /* STATS DI CARD */
    .stats-wrap {
        display: flex;
        gap: 10px;
        align-items: center;
        max-width: 50%;
        justify-content: flex-end;
    }

    .stat-single {
        display: flex;
        align-items: center;
        gap: 3px;
    }

    /* SIDEBAR */
    .sidebar {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        width: 100%;
        min-width: 0;
    }

    .widget {
        background: var(--bg-card);
        padding: 1.5rem;
        border-radius: var(--radius-lg);
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        width: 100%;
        overflow: hidden;
    }

    .widget-head {
        font-size: 1rem;
        font-weight: 700;
        margin-bottom: 1.2rem;
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 0.8rem;
        color: var(--text-primary);
    }

    .stats-grid-inner {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .pop-item {
        display: flex;
        gap: 12px;
        margin-bottom: 12px;
        align-items: center;
    }

    .pop-num {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--brand-red);
        opacity: 0.4;
        flex-shrink: 0;
        width: 20px;
        text-align: center;
    }

    .pop-info {
        min-width: 0;
        flex: 1;
    }

    .pop-info h5 {
        font-size: 0.95rem;
        margin: 0;
        font-weight: 600;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* FEATURED ROW */
    .featured-row {
        display: flex;
        gap: 1.25rem;
        overflow-x: auto;
        padding: 0.5rem 0 1.5rem 0;
        margin-bottom: 2rem;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        width: 100%;
    }

    .featured-row::-webkit-scrollbar {
        height: 6px;
    }

    .featured-row::-webkit-scrollbar-thumb {
        background: var(--border-color);
        border-radius: 4px;
    }

    .featured-item-wrapper {
        min-width: 280px;
        max-width: 280px;
        scroll-snap-align: start;
        flex-shrink: 0;
    }

    /* PAGINATION */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 6px;
        margin-top: 3rem;
        flex-wrap: wrap;
    }

    .page-link {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        color: var(--text-primary);
        font-weight: 600;
        transition: 0.2s;
    }

    .page-link:hover,
    .page-link.active {
        background: var(--brand-red);
        color: white;
        border-color: var(--brand-red);
    }

    /* THEME TOGGLE */
    .theme-btn {
        position: fixed;
        bottom: 25px;
        right: 25px;
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: var(--brand-red);
        color: white;
        border: none;
        cursor: pointer;
        font-size: 1.4rem;
        box-shadow: var(--shadow-lg);
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s;
    }

    .theme-btn:hover {
        transform: rotate(180deg) scale(1.1);
    }

    /* ANIMATION */
    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* MEDIA QUERIES MOBILE (992px) */
    @media (max-width: 992px) {
        .main-layout {
            grid-template-columns: 1fr;
        }

        .sidebar {
            order: 2;
            margin-top: 2rem;
        }

        .stats-grid-inner {
            grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
        }

        .filter-wrapper {
            padding: 1rem;
        }
    }

    @media (max-width: 768px) {
        .modern-container {
            padding: 0 1rem;
        }

        .card-thumb {
            height: 160px;
        }

        .page-link {
            width: 36px;
            height: 36px;
            font-size: 0.9rem;
        }

        .page-title {
            font-size: 2rem;
        }

        .search-input {
            width: 100%;
        }

        .featured-item-wrapper {
            min-width: 85%;
            max-width: 85%;
        }
    }
</style>

<div class="modern-container">

    <div class="page-header">
        <h1 class="page-title">Semua Artikel</h1>
        <p style="color:var(--text-secondary);">Jelajahi wawasan terbaru dan cerita inspiratif.</p>

        <form method="GET" class="filter-wrapper" id="searchForm">
            <div class="filter-item" style="flex: 2;">
                <div style="position:relative;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" id="searchInput" class="search-input"
                        placeholder="Cari artikel..."
                        value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    <div id="searchResults" class="query-results"></div>
                </div>
            </div>

            <div class="filter-item">
                <select name="category" class="select-input" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat['slug']); ?>" <?php echo $category == $cat['slug'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-item">
                <select name="sort" class="select-input" onchange="this.form.submit()">
                    <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                    <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>Terpopuler</option>
                    <option value="oldest" <?php echo $sort == 'oldest' ? 'selected' : ''; ?>>Terlama</option>
                </select>
            </div>
        </form>
    </div>

    <div class="main-layout">

        <main style="min-width: 0;">

            <?php if (!empty($featured_articles)): ?>
                <div style="margin-bottom: 2.5rem;">
                    <h3 style="margin-bottom: 1rem; font-weight:800; font-size: 1.25rem;">Unggulan <span style="color:var(--brand-red)">#</span></h3>
                    <div class="featured-row">
                        <?php foreach ($featured_articles as $f):
                            $fThumb = $f['featured_image'] ?: 'assets/img/default.jpg';
                        ?>
                            <div class="featured-item-wrapper">
                                <div class="card">
                                    <div style="height:150px; overflow:hidden; position:relative;">
                                        <div class="gold-badge"><i class="fas fa-crown"></i></div>
                                        <a href="article.php?slug=<?php echo $f['slug']; ?>">
                                            <img src="<?php echo htmlspecialchars($fThumb); ?>" style="width:100%; height:100%; object-fit:cover;">
                                        </a>
                                    </div>
                                    <div style="padding:1rem;">
                                        <h4 style="font-size:1rem; margin:0 0 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">
                                            <a href="article.php?slug=<?php echo $f['slug']; ?>" style="color:var(--text-primary);"><?php echo htmlspecialchars($f['title']); ?></a>
                                        </h4>
                                        <div style="font-size:0.8rem; color:var(--text-muted);"><i class="far fa-heart"></i> <?php echo $f['like_count']; ?> Likes</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (empty($articles)): ?>
                <div style="text-align:center; padding: 4rem 1rem; border:1px dashed var(--border-color); border-radius:12px;">
                    <i class="fas fa-search" style="font-size:3rem; color:var(--text-muted); margin-bottom:1rem;"></i>
                    <h3>Tidak ditemukan</h3>
                    <a href="articles.php" class="page-link" style="width:auto; padding:0 20px; margin:1rem auto;">Reset Filter</a>
                </div>
            <?php else: ?>
                <div class="articles-grid">
                    <?php foreach ($articles as $index => $article):
                        $thumbnail = $article['featured_image'];
                        if (!$thumbnail && preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $article['content'], $image_match)) {
                            $thumbnail = $image_match['src'];
                        }
                        $delay = $index * 0.05;
                        $readTime = calculateReadingTime($article['content']);
                    ?>
                        <article class="card" style="animation: fadeUp 0.5s ease <?php echo $delay; ?>s backwards;">
                            <div class="card-thumb">
                                <?php if ($thumbnail): ?>
                                    <a href="article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>">
                                        <img src="<?php echo htmlspecialchars($thumbnail); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                                    </a>
                                <?php else: ?>
                                    <div style="width:100%; height:100%; background:var(--bg-surface); display:flex; align-items:center; justify-content:center;"><i class="fas fa-image fa-2x" style="color:var(--text-muted);"></i></div>
                                <?php endif; ?>

                                <?php if ($article['category_name']): ?>
                                    <span class="card-badge"><?php echo htmlspecialchars($article['category_name']); ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="card-content">
                                <div class="card-meta">
                                    <span><?php echo date('d M Y', strtotime($article['created_at'])); ?></span>
                                    <span>&bull;</span>
                                    <span><?php echo $readTime; ?> min</span>
                                </div>
                                <h3 class="card-title">
                                    <a href="article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>">
                                        <?php echo htmlspecialchars($article['title']); ?>
                                    </a>
                                </h3>
                                <p class="card-excerpt">
                                    <?php echo htmlspecialchars(substr(strip_tags($article['content']), 0, 90)) . '...'; ?>
                                </p>
                                <div class="card-footer">
                                    <div class="author-wrap">
                                        <?php
                                        // 1. Cek apakah file gambar valid dan ada fisiknya
                                        $showImage = false;
                                        $finalAvatarUrl = '';

                                        if (!empty($article['author_avatar'])) {
                                            $rawPath = $article['author_avatar'];
                                            // Fix path ke folder admin
                                            $relativePath = (strpos($rawPath, 'admin/') === false) ? 'admin/' . ltrim($rawPath, '/') : $rawPath;

                                            // Cek fisik file
                                            if (file_exists($relativePath)) {
                                                $showImage = true;
                                                $finalAvatarUrl = $relativePath;
                                            }
                                        }
                                        ?>

                                        <?php if ($showImage): ?>
                                            <img src="<?php echo htmlspecialchars($finalAvatarUrl); ?>" class="author-av" alt="Avatar" style="object-fit: cover;">

                                        <?php else: ?>
                                            <?php
                                            $name = !empty($article['username']) ? $article['username'] : 'Admin';

                                            // LOGIKA BARU: Ambil 2 huruf pertama langsung
                                            // Contoh: "faiz" -> "fa" -> "FA"
                                            $initials = strtoupper(substr($name, 0, 2));

                                            // Warna-warni konsisten berdasarkan panjang nama
                                            $colors = ['#EF4444', '#F59E0B', '#10B981', '#3B82F6', '#6366F1', '#8B5CF6', '#EC4899'];
                                            $bgIndex = strlen($name) % count($colors);
                                            $bgColor = $colors[$bgIndex];
                                            ?>

                                            <div class="author-av" style="
                                                background-color: <?php echo $bgColor; ?>; 
                                                color: #fff; 
                                                display: flex; 
                                                align-items: center; 
                                                justify-content: center; 
                                                font-weight: 700; 
                                                font-size: 13px; /* Sesuaikan agar 2 huruf muat */
                                                line-height: 1;
                                                width: 40px; /* Sesuaikan dengan CSS Anda (misal 35px atau 40px) */
                                                height: 40px; /* Sesuaikan dengan CSS Anda */
                                                border-radius: 50%;
                                                overflow: hidden;
                                            ">
                                                <?php echo htmlspecialchars($initials); ?>
                                            </div>
                                        <?php endif; ?>

                                        <span><?php echo htmlspecialchars($article['username']); ?></span>
                                    </div>

                                    <div class="stats-wrap">
                                        <div class="stat-single" title="Views">
                                            <i class="far fa-eye"></i> <?php echo number_format($article['views']); ?>
                                        </div>
                                        <div class="stat-single" title="Komentar">
                                            <i class="far fa-comment"></i> <?php echo $article['comment_count']; ?>
                                        </div>
                                        <div class="stat-single" title="Suka">
                                            <i class="far fa-heart"></i> <?php echo $article['like_count']; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($current_page > 1): ?>
                            <a class="page-link" href="<?php echo get_pagination_url($current_page - 1, $search, $category, $sort); ?>"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $current_page - 2);
                        $end = min($total_pages, $current_page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a class="page-link <?php echo $i == $current_page ? 'active' : ''; ?>"
                                href="<?php echo get_pagination_url($i, $search, $category, $sort); ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($current_page < $total_pages): ?>
                            <a class="page-link" href="<?php echo get_pagination_url($current_page + 1, $search, $category, $sort); ?>"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>

        <aside class="sidebar">

            <div class="widget">
                <div class="widget-head">Statistik</div>
                <div class="stats-grid-inner">
                    <div style="text-align:center; padding:10px; background:var(--bg-surface); border-radius:8px;">
                        <strong style="display:block; color:var(--brand-red); font-size:1.1rem;"><?php echo number_format($stats['total_articles']); ?></strong>
                        <small style="color:var(--text-secondary);">Artikel</small>
                    </div>
                    <div style="text-align:center; padding:10px; background:var(--bg-surface); border-radius:8px;">
                        <strong style="display:block; color:var(--brand-red); font-size:1.1rem;"><?php echo number_format($stats['total_views']); ?></strong>
                        <small style="color:var(--text-secondary);">Views</small>
                    </div>
                </div>
            </div>

            <div class="widget">
                <div class="widget-head">Kategori</div>
                <div style="display:flex; flex-direction:column; gap:5px;">
                    <?php foreach ($categories as $cat): ?>
                        <a href="articles.php?category=<?php echo htmlspecialchars($cat['slug']); ?>"
                            style="display:flex; justify-content:space-between; padding:8px 10px; border-radius:8px; background:var(--bg-surface); color:var(--text-secondary); align-items:center;">
                            <span><?php echo htmlspecialchars($cat['name']); ?></span>
                            <span style="background:var(--bg-card); padding:2px 8px; border-radius:4px; font-size:0.7rem; font-weight:700;"><?php echo $cat['article_count']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="widget">
                <div class="widget-head">Populer</div>
                <?php foreach ($popular_articles as $idx => $pop): ?>
                    <a href="article.php?slug=<?php echo $pop['slug']; ?>" class="pop-item">
                        <span class="pop-num"><?php echo $idx + 1; ?></span>
                        <div class="pop-info">
                            <h5><?php echo htmlspecialchars($pop['title']); ?></h5>
                            <small style="color:var(--text-muted);"><i class="far fa-eye"></i> <?php echo number_format($pop['views']); ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

    </div>
</div>

<button id="themeToggle" class=""><i class="fas fa-moon"></i></button>

<script>
    // Theme Logic
    const toggleBtn = document.getElementById('themeToggle');
    const icon = toggleBtn.querySelector('i');
    const html = document.documentElement;

    if (localStorage.getItem('theme') === 'dark') {
        html.setAttribute('data-theme', 'dark');
        icon.className = 'fas fa-sun';
    }

    toggleBtn.addEventListener('click', () => {
        const isDark = html.getAttribute('data-theme') === 'dark';
        const target = isDark ? 'light' : 'dark';
        html.setAttribute('data-theme', target);
        localStorage.setItem('theme', target);
        icon.className = target === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    });

    // Live Search Logic (Preserved)
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    const searchResults = document.getElementById('searchResults');
    let searchTimeout;

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const term = this.value.trim();
            clearTimeout(searchTimeout);
            if (term.length === 0) {
                searchResults.style.display = 'none';
                return;
            }
            searchResults.style.display = 'block';
            searchResults.innerHTML = '<div style="padding:10px; text-align:center;">Mencari...</div>';

            searchTimeout = setTimeout(() => {
                const formData = new FormData();
                formData.append('search', term);
                formData.append('action', 'live_search');
                fetch('ajax/search.php', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success || data.articles.length === 0) {
                            searchResults.innerHTML = '<div style="padding:10px; text-align:center;">Tidak ada hasil</div>';
                            return;
                        }
                        let html = '';
                        data.articles.forEach(a => {
                            html += `<a href="article.php?slug=${a.slug}" class="search-result-item">${a.title}</a>`;
                        });
                        searchResults.innerHTML = html;
                    });
            }, 300);
        });
    }
</script>

<?php
function get_pagination_url($page, $search = '', $category = '', $sort = '')
{
    $params = [];
    if (!empty($search)) $params['search'] = $search;
    if (!empty($category)) $params['category'] = $category;
    if (!empty($sort) && $sort != 'newest') $params['sort'] = $sort;
    $params['page'] = $page;
    return 'articles.php?' . http_build_query($params);
}
require_once 'partials/footer.php';
?>