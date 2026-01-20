<?php
// admin/articles_list.php
$pageTitle = 'Articles Management';
$pageDescription = 'Manage articles on Wakanda Blog';
$basePath = '../';
require_once '../config.php';
require_once '../partials/header.php';

requireAdmin();

$db = getDB();

// Handle filters
$status = $_GET['status'] ?? 'all';
$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$perPage = 10;

// Build query conditions
$conditions = [];
$params = [];
$paramTypes = '';

if ($status !== 'all') {
    $conditions[] = 'a.is_published = ?';
    $params[] = $status === 'published' ? 1 : 0;
    $paramTypes .= 'i';
}

if ($category !== 'all') {
    $conditions[] = 'a.category_id = ?';
    $params[] = (int)$category;
    $paramTypes .= 'i';
}

if (!empty($search)) {
    $conditions[] = '(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)';
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $paramTypes .= 'sssss';
}

$whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// Get total count
$countQuery = 'SELECT COUNT(DISTINCT a.id) as total 
               FROM articles a 
               LEFT JOIN users u ON a.author_id = u.id 
               ' . $whereClause;
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$totalArticles = $stmt->fetch()['total'];
$totalPages = ceil($totalArticles / $perPage);

// Get articles with pagination
$offset = ($page - 1) * $perPage;
$query = '
    SELECT a.*, 
           u.username as author_username,
           u.full_name as author_name,
           u.avatar as author_avatar,
           c.name as category_name,
           c.slug as category_slug,
           c.color as category_color,
           (SELECT COUNT(*) FROM favorites f WHERE f.article_id = a.id) as favorite_count
    FROM articles a
    LEFT JOIN users u ON a.author_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    ' . $whereClause . '
    GROUP BY a.id
    ORDER BY a.created_at DESC
    LIMIT ? OFFSET ?
';

// Add LIMIT dan OFFSET ke parameters
$paramsPagination = $params;
$paramsPagination[] = (int)$perPage;
$paramsPagination[] = (int)$offset;

$stmt = $db->prepare($query);

// Bind parameters satu per satu dengan tipe yang benar
foreach ($paramsPagination as $key => $value) {
    $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($key + 1, $value, $paramType);
}

$stmt->execute();
$articles = $stmt->fetchAll();

// Get categories for filter
$stmt = $db->query('SELECT id, name, color FROM categories WHERE is_active = 1 ORDER BY name');
$categories = $stmt->fetchAll();

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $action = $_POST['bulk_action'];
        $selected_ids = $_POST['selected_articles'] ?? [];

        if (!empty($selected_ids)) {
            $ids = implode(',', array_map('intval', $selected_ids));

            try {
                $db->beginTransaction();

                if ($action === 'publish') {
                    $stmt = $db->prepare('UPDATE articles SET is_published = 1, published_at = NOW() WHERE id IN (' . $ids . ')');
                    $stmt->execute();
                    $success = 'Selected articles published successfully';
                    logAdminActivity('bulk_publish_articles', 'Published ' . count($selected_ids) . ' articles');
                } elseif ($action === 'unpublish') {
                    $stmt = $db->prepare('UPDATE articles SET is_published = 0, published_at = NULL WHERE id IN (' . $ids . ')');
                    $stmt->execute();
                    $success = 'Selected articles unpublished successfully';
                    logAdminActivity('bulk_unpublish_articles', 'Unpublished ' . count($selected_ids) . ' articles');
                } elseif ($action === 'featured') {
                    // FITUR BARU: Tandai sebagai unggulan
                    $stmt = $db->prepare('UPDATE articles SET is_featured = 1 WHERE id IN (' . $ids . ')');
                    $stmt->execute();
                    $success = 'Selected articles marked as Featured';
                    logAdminActivity('bulk_featured_articles', 'Featured ' . count($selected_ids) . ' articles');
                } elseif ($action === 'unfeatured') {
                    // FITUR BARU: Hapus dari unggulan
                    $stmt = $db->prepare('UPDATE articles SET is_featured = 0 WHERE id IN (' . $ids . ')');
                    $stmt->execute();
                    $success = 'Selected articles removed from Featured list';
                    logAdminActivity('bulk_unfeatured_articles', 'Unfeatured ' . count($selected_ids) . ' articles');
                } elseif ($action === 'delete') {
                    // Delete associated data first
                    $db->prepare('DELETE FROM article_tags WHERE article_id IN (' . $ids . ')')->execute();
                    $db->prepare('DELETE FROM favorites WHERE article_id IN (' . $ids . ')')->execute();
                    $db->prepare('DELETE FROM likes WHERE article_id IN (' . $ids . ')')->execute();
                    $db->prepare('DELETE FROM comments WHERE article_id IN (' . $ids . ')')->execute();
                    $db->prepare('DELETE FROM article_views_log WHERE article_id IN (' . $ids . ')')->execute();

                    // Delete articles
                    $stmt = $db->prepare('DELETE FROM articles WHERE id IN (' . $ids . ')');
                    $stmt->execute();
                    $success = 'Selected articles deleted successfully';
                    logAdminActivity('bulk_delete_articles', 'Deleted ' . count($selected_ids) . ' articles');
                }

                $db->commit();

                // Use JavaScript redirect to refresh
                echo '<script>window.location.href = "articles_list.php?' . http_build_query($_GET) . '";</script>';
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                $errors[] = 'Error performing bulk action: ' . $e->getMessage();
            }
        }
    }
}

$errors = $errors ?? [];
$success = $success ?? '';
?>

<style>
    /* VARIABLES: RED-BLACK THEME */
    :root {
        --list-primary: #dc2626;
        --list-dark: #991b1b;
        --list-accent: #fee2e2;

        --list-bg: #f8fafc;
        --list-card: #ffffff;
        --list-text: #1e293b;
        --list-text-muted: #64748b;
        --list-border: #e2e8f0;

        --list-bg-dark: #0f172a;
        --list-card-dark: #171717;
        --list-text-dark: #f1f5f9;

        --list-radius: 16px;
        --list-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --list-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* 2. GLOBAL RESET */
    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background-color: var(--list-bg);
        color: var(--list-text);
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* 3. DARK MODE OVERRIDES */
    body.dark-mode,
    body.dark-theme,
    [data-bs-theme="dark"] body {
        --list-bg: #0a0a0a;
        --list-card: #171717;
        --list-text: #f1f5f9;
        --list-text-muted: #9ca3af;
        --list-border: #262626;

        background-color: var(--list-bg) !important;
        color: var(--list-text) !important;
    }

    body.dark-mode .article-card,
    body.dark-mode .filter-bar,
    body.dark-mode .alert-box,
    body.dark-mode .form-control,
    body.dark-mode .select-custom,
    body.dark-mode .page-link {
        background-color: var(--list-card);
        border-color: var(--list-border);
        color: var(--list-text);
    }

    body.dark-mode .card-footer {
        border-color: var(--list-border);
    }

    /* 4. LAYOUT WRAPPER */
    .articles-wrapper {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1.5rem;
        animation: fadeIn 0.6s ease-out;
    }

    /* 5. HEADER SECTION */
    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .list-title h1 {
        font-size: 2rem;
        font-weight: 800;
        color: var(--list-primary);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .list-title span {
        font-size: 1rem;
        color: var(--list-text-muted);
        font-weight: 500;
    }

    .btn-add {
        background: var(--list-primary);
        color: white;
        padding: 10px 20px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
    }

    /* 6. FILTER BAR */
    .filter-bar {
        background: var(--list-card);
        padding: 1.5rem;
        border-radius: var(--list-radius);
        box-shadow: var(--list-shadow);
        border: 1px solid var(--list-border);
        margin-bottom: 2rem;
    }

    .filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        align-items: end;
    }

    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .form-control,
    .select-custom {
        width: 100%;
        padding: 0.8rem;
        border-radius: 10px;
        border: 1px solid var(--list-border);
        background: transparent;
        color: inherit;
        transition: 0.2s;
    }

    .form-control:focus,
    .select-custom:focus {
        outline: none;
        border-color: var(--list-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .btn-filter {
        background: var(--list-card);
        border: 1px solid var(--list-border);
        color: var(--list-text);
        padding: 0.8rem 1.5rem;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        transition: 0.2s;
        width: 100%;
    }

    body.dark-mode .btn-filter {
        background: rgba(255, 255, 255, 0.05);
        color: white;
    }

    .btn-filter:hover {
        background: var(--list-primary);
        color: white;
        border-color: var(--list-primary);
    }

    /* 7. GRID CARD LAYOUT */
    .articles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 2rem;
    }

    .article-card {
        background: var(--list-card);
        border-radius: var(--list-radius);
        overflow: hidden;
        border: 1px solid var(--list-border);
        box-shadow: var(--list-shadow);
        transition: 0.3s;
        display: flex;
        flex-direction: column;
        position: relative;
    }

    .article-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        border-color: var(--list-primary);
    }

    /* Thumbnail & Badges */
    .card-thumb {
        height: 180px;
        width: 100%;
        background: #eee;
        position: relative;
        overflow: hidden;
    }

    .card-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .article-card:hover .card-thumb img {
        transform: scale(1.1);
    }

    .status-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        color: white;
        text-transform: uppercase;
        z-index: 2;
    }

    .status-pub {
        background: #10b981;
    }

    .status-draft {
        background: #f59e0b;
    }

    /* FEATURED BADGE (BARU) */
    .feat-badge {
        position: absolute;
        top: 10px;
        left: 40px;
        /* Geser agar tidak menimpa checkbox */
        background: #ffd700;
        color: #854d0e;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 800;
        z-index: 2;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
    }

    /* Card Content */
    .card-body {
        padding: 1.5rem;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .card-meta {
        font-size: 0.8rem;
        color: var(--list-text-muted);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .card-meta i {
        color: var(--list-primary);
    }

    .card-title {
        font-size: 1.1rem;
        font-weight: 700;
        margin: 0 0 0.8rem;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .card-title a {
        color: inherit;
        text-decoration: none;
        transition: 0.2s;
    }

    .card-title a:hover {
        color: var(--list-primary);
    }

    .card-excerpt {
        font-size: 0.9rem;
        color: var(--list-text-muted);
        margin-bottom: 1.5rem;
        line-height: 1.6;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        flex: 1;
    }

    .card-footer {
        padding-top: 1rem;
        border-top: 1px solid var(--list-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--list-text-muted);
        transition: 0.2s;
        border: 1px solid transparent;
    }

    .btn-icon:hover {
        background: rgba(220, 38, 38, 0.1);
        color: var(--list-primary);
    }

    .select-check {
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 5;
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: var(--list-primary);
    }

    /* Bulk Actions */
    .bulk-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: rgba(220, 38, 38, 0.05);
        border-radius: 12px;
        border: 1px dashed var(--list-primary);
    }

    .bulk-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    /* Pagination & Alerts */
    .pagination-wrap {
        margin-top: 3rem;
        display: flex;
        justify-content: center;
        gap: 10px;
    }

    .page-link {
        padding: 8px 16px;
        border-radius: 50px;
        background: var(--list-card);
        border: 1px solid var(--list-border);
        color: inherit;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s;
    }

    .page-link:hover,
    .page-link.active {
        background: var(--list-primary);
        color: white;
        border-color: var(--list-primary);
    }

    .alert-box {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        display: flex;
        gap: 10px;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
    }

    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .articles-grid {
            grid-template-columns: 1fr;
        }

        .filter-form {
            grid-template-columns: 1fr;
        }

        .list-header {
            flex-direction: column;
            text-align: center;
        }

        .bulk-bar {
            flex-direction: column;
            gap: 15px;
        }

        .bulk-right {
            width: 100%;
            flex-direction: column;
        }

        #bulk_action {
            width: 100% !important;
        }

        #apply-bulk {
            width: 100%;
        }
    }
</style>

<div class="articles-wrapper">

    <div class="list-header">
        <div class="list-title">
            <h1><i class="fas fa-layer-group"></i> Manage Articles</h1>
            <span>Total: <?php echo $totalArticles; ?> items</span>
        </div>
        <a href="articles_add.php" class="btn-add">
            <i class="fas fa-plus"></i> Create New
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert-box alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                <?php foreach ($errors as $error): ?>
                    <div><?php echo $error; ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert-box alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <div class="filter-bar">
        <form method="GET" action="" class="filter-form">
            <div class="form-group">
                <label><i class="fas fa-search"></i> Search</label>
                <input type="text" name="search" class="form-control"
                    value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Title, content...">
            </div>

            <div class="form-group">
                <label><i class="fas fa-filter"></i> Status</label>
                <select name="status" class="select-custom">
                    <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="published" <?php echo $status === 'published' ? 'selected' : ''; ?>>Published</option>
                    <option value="draft" <?php echo $status === 'draft' ? 'selected' : ''; ?>>Draft</option>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fas fa-folder"></i> Category</label>
                <select name="category" class="select-custom">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn-filter" style="width:100%;">Apply Filter</button>
            </div>
        </form>
    </div>

    <form method="POST" action="" id="bulk-form">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

        <div class="bulk-bar">
            <div class="bulk-left">
                <input type="checkbox" id="select-all" class="select-check" style="position:relative; top:0; left:0;">
                <label for="select-all" style="font-weight:600; cursor:pointer;">Select All</label>
            </div>
            <div class="bulk-right" style="display:flex; gap:10px;">
                <select name="bulk_action" id="bulk_action" class="select-custom" style="width:auto;">
                    <option value="">-- Bulk Actions --</option>
                    <option value="publish">Publish</option>
                    <option value="unpublish">Unpublish</option>
                    <option value="featured">Mark as Featured</option>
                    <option value="unfeatured">Remove from Featured</option>
                    <option value="delete">Delete</option>
                </select>
                <button type="submit" class="btn-filter" id="apply-bulk" disabled>Apply</button>
            </div>
        </div>

        <div class="articles-grid">
            <?php if (empty($articles)): ?>
                <div style="grid-column:1/-1; text-align:center; padding:3rem;">
                    <i class="fas fa-box-open fa-3x" style="color:#cbd5e1; margin-bottom:1rem;"></i>
                    <h3>No articles found</h3>
                    <p style="color:#64748b;">Try adjusting your search or filters.</p>
                </div>
            <?php else: ?>
                <?php foreach ($articles as $article):
                    $statusClass = $article['is_published'] ? 'status-pub' : 'status-draft';
                    $statusText = $article['is_published'] ? 'Published' : 'Draft';

                    // FIX PATH GAMBAR ADMIN
                    $rawImg = $article['featured_image'] ?? '';
                    if (!empty($rawImg) && strpos($rawImg, 'http') === false && strpos($rawImg, '../') === false) {
                        $featImg = '../' . ltrim($rawImg, '/');
                    } else {
                        $featImg = !empty($rawImg) ? $rawImg : 'https://via.placeholder.com/300x180?text=No+Image';
                    }

                    // Check Featured
                    $isFeatured = isset($article['is_featured']) && $article['is_featured'] == 1;
                ?>
                    <div class="article-card">
                        <input type="checkbox" name="selected_articles[]" value="<?php echo $article['id']; ?>" class="select-check article-checkbox">

                        <span class="status-badge <?php echo $statusClass; ?>">
                            <?php echo $statusText; ?>
                        </span>

                        <?php if ($isFeatured): ?>
                            <span class="feat-badge" title="Featured Article"><i class="fas fa-star"></i> Featured</span>
                        <?php endif; ?>

                        <div class="card-thumb">
                            <img src="<?php echo htmlspecialchars($featImg); ?>" loading="lazy" alt="Thumb" onerror="this.src='https://via.placeholder.com/300x180?text=Error'">
                        </div>

                        <div class="card-body">
                            <div class="card-meta">
                                <span><i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($article['created_at'])); ?></span>
                                <span><i class="far fa-eye"></i> <?php echo $article['views']; ?></span>
                            </div>

                            <h3 class="card-title">
                                <a href="../article.php?slug=<?php echo htmlspecialchars($article['slug']); ?>" target="_blank">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </a>
                            </h3>

                            <div class="card-excerpt">
                                <?php echo htmlspecialchars(substr(strip_tags($article['content']), 0, 100)) . '...'; ?>
                            </div>

                            <div class="card-footer">
                                <div style="font-size:0.8rem; font-weight:600; color:var(--list-primary);">
                                    <?php echo htmlspecialchars($article['category_name'] ?? 'Uncategorized'); ?>
                                </div>
                                <div style="display:flex; gap:5px;">
                                    <a href="articles_edit.php?id=<?php echo $article['id']; ?>" class="btn-icon" title="Edit">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <a href="articles_delete.php?id=<?php echo $article['id']; ?>" class="btn-icon" title="Delete" onclick="return confirm('Delete this article?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </form>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap">
            <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">&laquo; Prev</a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"
                    class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">Next &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Force Dark Mode Check
        const savedTheme = localStorage.getItem('theme');
        const body = document.body;

        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            body.classList.add('dark-mode');
        }

        // 2. Bulk Selection Logic
        const selectAll = document.getElementById('select-all');
        const checkboxes = document.querySelectorAll('.article-checkbox');
        const bulkBtn = document.getElementById('apply-bulk');
        const bulkSelect = document.getElementById('bulk_action');

        function updateBtnState() {
            const anyChecked = document.querySelectorAll('.article-checkbox:checked').length > 0;
            const actionSelected = bulkSelect.value !== '';
            bulkBtn.disabled = !(anyChecked && actionSelected);

            if (!bulkBtn.disabled) {
                bulkBtn.style.background = 'var(--list-primary)';
                bulkBtn.style.color = 'white';
            } else {
                bulkBtn.style.background = '';
                bulkBtn.style.color = '';
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateBtnState();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBtnState);
        });

        if (bulkSelect) {
            bulkSelect.addEventListener('change', updateBtnState);
        }
    });
</script>

<?php require_once '../partials/footer.php'; ?>