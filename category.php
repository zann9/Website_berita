<?php
// category.php
$pageTitle = 'Categories Management';
$pageDescription = 'Manage article categories for Wakanda Blog';
require_once 'config.php';
require_once 'partials/header.php';

requireAdmin();

$db = getDB();

// Initialize variables
$errors = [];
$success = '';
$editMode = false;
$editId = 0;
$categoryName = '';
$categorySlug = '';
$categoryDescription = '';

// Handle form submission - Add/Update Category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $slug = generateSlug($_POST['slug'] ?? $name);
        $description = sanitize($_POST['description'] ?? '');
        $parent_id = (int)($_POST['parent_id'] ?? 0);

        // Check if editing or adding
        $editMode = isset($_POST['edit_id']) && is_numeric($_POST['edit_id']);
        $categoryId = $editMode ? (int)$_POST['edit_id'] : 0;

        // Validation
        if (empty($name)) {
            $errors[] = 'Category name is required';
        }

        // Check if slug already exists (excluding current category when editing)
        $checkStmt = $db->prepare('SELECT id FROM categories WHERE slug = ?' . ($editMode ? ' AND id != ?' : ''));
        $checkParams = [$slug];
        if ($editMode) $checkParams[] = $categoryId;
        $checkStmt->execute($checkParams);

        if ($checkStmt->fetch()) {
            $errors[] = 'Slug already exists. Please choose a different one.';
        }

        if (empty($errors)) {
            try {
                if ($editMode) {
                    // Update category
                    $stmt = $db->prepare('
                        UPDATE categories 
                        SET name = ?, slug = ?, description = ?, parent_id = ?, updated_at = NOW() 
                        WHERE id = ?
                    ');
                    $stmt->execute([$name, $slug, $description, $parent_id ?: null, $categoryId]);

                    $success = 'Category updated successfully!';

                    // Log activity
                    $logStmt = $db->prepare('
                        INSERT INTO admin_logs (user_id, action, details, ip_address, user_agent)
                        VALUES (?, ?, ?, ?, ?)
                    ');
                    $logStmt->execute([
                        $_SESSION['user_id'],
                        'category_updated',
                        json_encode(['category_id' => $categoryId, 'name' => $name]),
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                } else {
                    // Insert new category
                    $stmt = $db->prepare('
                        INSERT INTO categories (name, slug, description, parent_id, created_at, updated_at)
                        VALUES (?, ?, ?, ?, NOW(), NOW())
                    ');
                    $stmt->execute([$name, $slug, $description, $parent_id ?: null]);

                    $categoryId = $db->lastInsertId();
                    $success = 'Category added successfully!';

                    // Log activity
                    $logStmt = $db->prepare('
                        INSERT INTO admin_logs (user_id, action, details, ip_address, user_agent)
                        VALUES (?, ?, ?, ?, ?)
                    ');
                    $logStmt->execute([
                        $_SESSION['user_id'],
                        'category_created',
                        json_encode(['category_id' => $categoryId, 'name' => $name]),
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                }

                // Reset form
                $categoryName = $categorySlug = $categoryDescription = '';
                $editMode = false;
            } catch (Exception $e) {
                $errors[] = 'Failed to save category: ' . $e->getMessage();
            }
        } else {
            // Keep form data if validation failed
            $categoryName = $name;
            $categorySlug = $slug;
            $categoryDescription = $description;
        }
    }
}

// Handle edit request
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $db->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $category = $stmt->fetch();

    if ($category) {
        $editMode = true;
        $categoryName = $category['name'];
        $categorySlug = $category['slug'];
        $categoryDescription = $category['description'];
        $parent_id = $category['parent_id'];
    }
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];

    // Check if category has articles
    $checkStmt = $db->prepare('SELECT COUNT(*) FROM articles WHERE category_id = ?');
    $checkStmt->execute([$deleteId]);
    $articleCount = $checkStmt->fetchColumn();

    if ($articleCount > 0) {
        $errors[] = 'Cannot delete category. There are ' . $articleCount . ' articles assigned to this category.';
    } else {
        try {
            // Check if category has subcategories
            $subCheck = $db->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = ?');
            $subCheck->execute([$deleteId]);
            $subCount = $subCheck->fetchColumn();

            if ($subCount > 0) {
                $errors[] = 'Cannot delete category. It has ' . $subCount . ' subcategories.';
            } else {
                // Delete category
                $stmt = $db->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$deleteId]);

                $success = 'Category deleted successfully!';

                // Log activity
                $logStmt = $db->prepare('
                    INSERT INTO admin_logs (user_id, action, details, ip_address, user_agent)
                    VALUES (?, ?, ?, ?, ?)
                ');
                $logStmt->execute([
                    $_SESSION['user_id'],
                    'category_deleted',
                    json_encode(['category_id' => $deleteId]),
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
            }
        } catch (Exception $e) {
            $errors[] = 'Failed to delete category: ' . $e->getMessage();
        }
    }
}

// Get all categories with hierarchy
function getCategoriesHierarchy($db, $parent_id = 0, $level = 0)
{
    $stmt = $db->prepare('SELECT * FROM categories WHERE parent_id = ? OR (parent_id IS NULL AND ? = 0) ORDER BY name');
    $stmt->execute([$parent_id ?: null, $parent_id]);
    $categories = $stmt->fetchAll();

    $result = [];
    foreach ($categories as $category) {
        $category['level'] = $level;
        $result[] = $category;

        // Get subcategories
        $subcategories = getCategoriesHierarchy($db, $category['id'], $level + 1);
        $result = array_merge($result, $subcategories);
    }

    return $result;
}

// Get categories for dropdown (excluding current category when editing)
function getCategoriesForDropdown($db, $excludeId = 0, $parent_id = 0, $level = 0)
{
    $stmt = $db->prepare('
        SELECT * FROM categories 
        WHERE id != ? AND (parent_id = ? OR (parent_id IS NULL AND ? = 0)) 
        ORDER BY name
    ');
    $stmt->execute([$excludeId, $parent_id ?: null, $parent_id]);
    $categories = $stmt->fetchAll();

    $options = [];
    foreach ($categories as $category) {
        $prefix = str_repeat('— ', $level);
        $options[] = [
            'id' => $category['id'],
            'name' => $prefix . $category['name']
        ];

        // Get subcategories
        $subOptions = getCategoriesForDropdown($db, $excludeId, $category['id'], $level + 1);
        $options = array_merge($options, $subOptions);
    }

    return $options;
}

$allCategories = getCategoriesHierarchy($db);
$dropdownCategories = getCategoriesForDropdown($db, $editId);

// Get category statistics
$totalCategories = $db->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$categoriesWithArticles = $db->query('SELECT COUNT(DISTINCT category_id) FROM articles WHERE category_id IS NOT NULL')->fetchColumn();
$topCategoryStmt = $db->query('
    SELECT c.name, COUNT(a.id) as article_count 
    FROM categories c 
    LEFT JOIN articles a ON c.id = a.category_id 
    GROUP BY c.id 
    ORDER BY article_count DESC 
    LIMIT 1
');
$topCategory = $topCategoryStmt->fetch();
?>

<main class="admin-dashboard">
    <!-- Dashboard Header Style -->
    <div class="dashboard-header">
        <h1><i class="fas fa-folder"></i> Categories Management</h1>
        <div class="welcome-message">
            <nav class="breadcrumb">
                <a href="dashboard.php">Dashboard</a> > Categories
            </nav>
        </div>
    </div>

    <!-- Stats Grid for Quick Info -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(43, 110, 246, 0.1); color: #2B6EF6;">
                <i class="fas fa-folder"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $totalCategories; ?></h3>
                <p>Total Categories</p>
            </div>
            <a href="#categoriesList" class="stat-link">View <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: #10B981;">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $categoriesWithArticles; ?></h3>
                <p>Active Categories</p>
            </div>
            <a href="#categoriesList" class="stat-link">View <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #8B5CF6;">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $topCategory ? $topCategory['article_count'] : 0; ?></h3>
                <p>Top Category Articles</p>
            </div>
            <a href="#categoriesList" class="stat-link">View <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #F59E0B;">
                <i class="fas fa-sitemap"></i>
            </div>
            <div class="stat-info">
                <h3><?php
                    $subCatCount = $db->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL')->fetchColumn();
                    echo $subCatCount;
                    ?></h3>
                <p>Subcategories</p>
            </div>
            <a href="#categoriesList" class="stat-link">View <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>

    <div class="content-grid">
        <!-- Left Column - Add/Edit Form -->
        <div class="left-column">
            <?php if (!empty($errors)): ?>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-circle"></i> Errors</h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-error">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-check-circle"></i> Success</h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-success">
                            <?php echo $success; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="dashboard-card" id="categoryForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <?php if ($editMode): ?>
                    <input type="hidden" name="edit_id" value="<?php echo $editId; ?>">
                <?php endif; ?>

                <div class="card-header">
                    <h3><i class="fas fa-<?php echo $editMode ? 'edit' : 'plus-circle'; ?>"></i>
                        <?php echo $editMode ? 'Edit Category' : 'Add New Category'; ?>
                    </h3>
                </div>

                <div class="card-body">
                    <div class="form-group">
                        <label for="name">Category Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required
                            value="<?php echo htmlspecialchars($categoryName); ?>"
                            placeholder="Enter category name">
                    </div>

                    <div class="form-group">
                        <label for="slug">Slug</label>
                        <input type="text" id="slug" name="slug" class="form-control"
                            value="<?php echo htmlspecialchars($categorySlug); ?>"
                            placeholder="Auto-generated from name">
                        <small class="form-text">URL-friendly version of the name. Auto-generated if left empty.</small>
                    </div>

                    <div class="form-group">
                        <label for="parent_id">Parent Category</label>
                        <select id="parent_id" name="parent_id" class="form-control">
                            <option value="0">No Parent (Main Category)</option>
                            <?php foreach ($dropdownCategories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo (isset($parent_id) && $parent_id == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text">Select parent category to create a subcategory</small>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"
                            placeholder="Optional category description"><?php echo htmlspecialchars($categoryDescription); ?></textarea>
                    </div>
                </div>

                <div class="card-body border-top">
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-<?php echo $editMode ? 'save' : 'plus'; ?> me-2"></i>
                            <?php echo $editMode ? 'Update Category' : 'Add Category'; ?>
                        </button>

                        <?php if ($editMode): ?>
                            <a href="categories.php" class="btn-secondary">
                                <i class="fas fa-times me-2"></i>Cancel Edit
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn-secondary" onclick="document.getElementById('categoryForm').reset();">
                                <i class="fas fa-undo me-2"></i>Reset Form
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right Column - Categories List -->
        <div class="right-column">
            <!-- Categories List -->
            <div class="dashboard-card" id="categoriesList">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> All Categories
                        <span class="badge bg-primary ms-2"><?php echo $totalCategories; ?></span>
                    </h3>
                    <div class="card-actions">
                        <a href="categories.php?export=csv" class="btn-small">
                            <i class="fas fa-download me-1"></i>Export
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <?php if (empty($allCategories)): ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h3>No Categories Yet</h3>
                            <p class="text-muted">Add your first category using the form on the left.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Slug</th>
                                        <th>Articles</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allCategories as $category):
                                        // Get article count for this category
                                        $articleStmt = $db->prepare('SELECT COUNT(*) FROM articles WHERE category_id = ?');
                                        $articleStmt->execute([$category['id']]);
                                        $articleCount = $articleStmt->fetchColumn();
                                    ?>
                                        <tr>
                                            <td>
                                                <div style="margin-left: <?php echo $category['level'] * 20; ?>px;">
                                                    <i class="fas fa-folder text-warning me-2"></i>
                                                    <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                    <?php if ($category['description']): ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($category['description']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <code class="slug-display">/category/<?php echo htmlspecialchars($category['slug']); ?></code>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $articleCount > 0 ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo $articleCount; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo date('d M Y', strtotime($category['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="categories.php?edit=<?php echo $category['id']; ?>"
                                                        class="btn-action btn-edit" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>

                                                    <a href="articles.php?category=<?php echo $category['id']; ?>"
                                                        class="btn-action btn-view" title="View Articles">
                                                        <i class="fas fa-eye"></i>
                                                    </a>

                                                    <?php if ($articleCount == 0): ?>
                                                        <a href="categories.php?delete=<?php echo $category['id']; ?>"
                                                            class="btn-action btn-delete"
                                                            title="Delete"
                                                            onclick="return confirm('Are you sure you want to delete this category?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="btn-action btn-disabled" title="Cannot delete (has articles)">
                                                            <i class="fas fa-trash text-muted"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> Category Statistics</h3>
                </div>
                <div class="card-body">
                    <div class="quick-stats">
                        <div class="stat-item">
                            <span class="stat-label">Total Categories:</span>
                            <span class="stat-value"><?php echo $totalCategories; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Main Categories:</span>
                            <span class="stat-value">
                                <?php
                                $mainCat = $db->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NULL')->fetchColumn();
                                echo $mainCat;
                                ?>
                            </span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Subcategories:</span>
                            <span class="stat-value"><?php echo $subCatCount; ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Categories with Articles:</span>
                            <span class="stat-value"><?php echo $categoriesWithArticles; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="articles_add.php" class="quick-action">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add Article</span>
                        </a>
                        <a href="tags.php" class="quick-action">
                            <i class="fas fa-tags"></i>
                            <span>Manage Tags</span>
                        </a>
                        <a href="media.php" class="quick-action">
                            <i class="fas fa-images"></i>
                            <span>Media Library</span>
                        </a>
                        <a href="dashboard.php" class="quick-action">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tips -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-lightbulb"></i> Category Tips</h3>
                </div>
                <div class="card-body">
                    <div class="tips-list">
                        <div class="tip-item">
                            <i class="fas fa-check-circle tip-icon text-success"></i>
                            <span>Keep category names short and descriptive</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-check-circle tip-icon text-success"></i>
                            <span>Use subcategories to organize related topics</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-check-circle tip-icon text-success"></i>
                            <span>Regularly clean up unused categories</span>
                        </div>
                        <div class="tip-item">
                            <i class="fas fa-check-circle tip-icon text-success"></i>
                            <span>Assign articles to relevant categories for better SEO</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
    .slug-display {
        background: #f8f9fa;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.85rem;
        color: #666;
        font-family: 'Courier New', monospace;
    }

    .action-buttons {
        display: flex;
        gap: 5px;
    }

    .btn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        text-decoration: none;
        transition: all 0.2s;
    }

    .btn-edit {
        background: rgba(37, 99, 235, 0.1);
        color: #2563eb;
    }

    .btn-edit:hover {
        background: #2563eb;
        color: white;
    }

    .btn-view {
        background: rgba(16, 185, 129, 0.1);
        color: #10b981;
    }

    .btn-view:hover {
        background: #10b981;
        color: white;
    }

    .btn-delete {
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
    }

    .btn-delete:hover {
        background: #ef4444;
        color: white;
    }

    .btn-disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: #f8fafc;
        padding: 12px 15px;
        text-align: left;
        font-weight: 600;
        color: #475569;
        border-bottom: 2px solid #e2e8f0;
    }

    .data-table td {
        padding: 12px 15px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .data-table tbody tr:hover {
        background: #f8fafc;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        opacity: 0.5;
    }

    .empty-state h3 {
        margin-bottom: 10px;
        color: #334155;
    }

    .empty-state p {
        color: #64748b;
    }

    .quick-stats .stat-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .quick-stats .stat-item:last-child {
        border-bottom: none;
    }

    .quick-stats .stat-label {
        color: #64748b;
    }

    .quick-stats .stat-value {
        font-weight: 600;
        color: #0f172a;
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .quick-action {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 15px 10px;
        background: #f8fafc;
        border-radius: 8px;
        text-decoration: none;
        color: #334155;
        transition: all 0.2s;
    }

    .quick-action:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
    }

    .quick-action i {
        font-size: 1.5rem;
        margin-bottom: 8px;
        color: #2B6EF6;
    }

    .quick-action span {
        font-size: 0.85rem;
        text-align: center;
    }

    .tips-list .tip-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 10px;
    }

    .tips-list .tip-item:last-child {
        margin-bottom: 0;
    }

    .tip-icon {
        margin-right: 10px;
        margin-top: 3px;
        flex-shrink: 0;
    }

    .badge {
        display: inline-block;
        padding: 4px 8px;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 12px;
    }

    .bg-primary {
        background: #2B6EF6;
        color: white;
    }

    .bg-success {
        background: #10B981;
        color: white;
    }

    .bg-secondary {
        background: #94a3b8;
        color: white;
    }
</style>

<script>
    // Auto-generate slug from name
    document.getElementById('name').addEventListener('input', function() {
        const name = this.value;
        const slugInput = document.getElementById('slug');

        // Only auto-generate if slug field is empty or matches the current auto-generated slug
        if (!slugInput.value || slugInput.value === generateSlug(name)) {
            slugInput.value = generateSlug(name);
        }
    });

    function generateSlug(text) {
        return text.toLowerCase()
            .replace(/[^\w\s-]/g, '') // Remove special characters
            .replace(/\s+/g, '-') // Replace spaces with hyphens
            .replace(/--+/g, '-') // Replace multiple hyphens with single
            .trim();
    }

    // Confirm before deleting
    function confirmDelete(categoryName) {
        return confirm(`Are you sure you want to delete "${categoryName}"? This action cannot be undone.`);
    }

    // Show loading state on form submit
    document.getElementById('categoryForm').addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        }
    });
</script>

<?php require_once '../partials/footer.php'; ?>