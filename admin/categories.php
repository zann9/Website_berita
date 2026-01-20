<?php
$pageTitle = 'Manage Categories';
$pageDescription = 'Manage article categories';
require_once '../config.php';
require_once '../partials/header.php';

// Pastikan fungsi-fungsi penting didefinisikan, jika tidak, kode akan berhenti.
if (!function_exists('requireAdmin') || !function_exists('getDB') || !function_exists('validateCSRFToken') || !function_exists('sanitize') || !function_exists('generateSlug') || !function_exists('logActivity') || !function_exists('generateCSRFToken')) {
    die('Essential functions (e.g., requireAdmin, getDB, generateCSRFToken, etc.) are missing from config.php or partials/header.php.');
}

requireAdmin();

$db = getDB();
$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $name = sanitize($_POST['name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $slug = generateSlug($name);

            if (empty($name)) {
                $errors[] = 'Category name is required';
            } else {
                // Check if slug exists
                $stmt = $db->prepare('SELECT id FROM categories WHERE slug = ?');
                $stmt->execute([$slug]);
                if ($stmt->fetch()) {
                    $slug = $slug . '-' . time(); // Ensure unique slug
                }

                $stmt = $db->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
                if ($stmt->execute([$name, $slug, $description])) {
                    $success = 'Category added successfully';
                    logActivity('Category added', 'Added category: ' . $name);
                } else {
                    $errors[] = 'Failed to add category';
                }
            }
        } elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $name = sanitize($_POST['name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $slug = generateSlug($name);

            if (empty($name)) {
                $errors[] = 'Category name is required';
            } else {
                // Check if slug exists (excluding current)
                $stmt = $db->prepare('SELECT id FROM categories WHERE slug = ? AND id != ?');
                $stmt->execute([$slug, $id]);
                if ($stmt->fetch()) {
                    $slug = $slug . '-' . time(); // Ensure unique slug
                }

                $stmt = $db->prepare('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?');
                if ($stmt->execute([$name, $slug, $description, $id])) {
                    $success = 'Category updated successfully';
                    logActivity('Category updated', 'Updated category: ' . $name);
                } else {
                    $errors[] = 'Failed to update category';
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);

            // Check if category has posts
            $stmt = $db->prepare('SELECT COUNT(*) FROM articles WHERE category_id = ?'); // Adjusted table name if needed based on context
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Cannot delete category with existing posts';
            } else {
                $stmt = $db->prepare('DELETE FROM categories WHERE id = ?');
                if ($stmt->execute([$id])) {
                    $success = 'Category deleted successfully';
                    logActivity('Category deleted', 'Deleted category ID: ' . $id);
                } else {
                    $errors[] = 'Failed to delete category';
                }
            }
        }
    }
}

// ----------------------------------------------------
// Get all categories (kueri yang aman dan sesuai dengan code yang Anda berikan)
try {
    $categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Memberikan error database yang lebih jelas jika gagal fetch
    $categories = [];
    $errors[] = 'Database error fetching categories: ' . htmlspecialchars($e->getMessage());
}
?>
<style>
    /* 1. CONFIG VARIABLES */
    :root {
        --cat-primary: #dc2626;
        --cat-dark: #991b1b;
        --cat-accent: #fee2e2;

        /* Light Mode Default */
        --cat-bg: #f8fafc;
        --cat-card: #ffffff;
        --cat-text: #1e293b;
        --cat-text-muted: #64748b;
        --cat-border: #e2e8f0;

        /* Dark Mode Colors */
        --cat-bg-dark: #0f172a;
        --cat-card-dark: #1e293b;
        --cat-text-dark: #f1f5f9;
        --cat-text-muted-dark: #94a3b8;
        --cat-border-dark: #334155;
        --cat-accent-dark: #331010;

        --cat-radius: 16px;
        --cat-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --cat-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* 2. GLOBAL RESET & BASE */
    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', system-ui, sans-serif;
        background-color: var(--cat-bg);
        color: var(--cat-text);
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* 3. DARK MODE ENGINE (SUPPORT HEADERS) */
    /* Menangkap class 'dark-theme' (dari header) DAN 'dark-mode' (manual) */
    body.dark-mode,
    body.dark-theme,
    [data-bs-theme="dark"] body {
        background-color: var(--cat-bg-dark) !important;
        color: var(--cat-text-dark) !important;
    }

    /* Override Elemen Halaman saat Dark Mode */
    body.dark-mode .cat-card,
    body.dark-theme .cat-card,
    body.dark-mode .form-card,
    body.dark-theme .form-card,
    body.dark-mode .modal-content,
    body.dark-theme .modal-content,
    body.dark-mode .form-control,
    body.dark-theme .form-control {
        background-color: var(--cat-card-dark) !important;
        border-color: var(--cat-border-dark) !important;
        color: var(--cat-text-dark) !important;
    }

    /* ========================================= */
    /* 🔥 FIX UTAMA: PAKSA HEADER JADI GELAP 🔥 */
    /* ========================================= */
    body.dark-mode .admin-header,
    body.dark-theme .admin-header {
        background: var(--cat-card-dark) !important;
        /* Timpa warna header.php */
        border-bottom-color: var(--cat-border-dark) !important;
        box-shadow: none !important;
    }

    /* Ubah warna teks di dalam header saat gelap */
    body.dark-mode .admin-header .logo-text,
    body.dark-theme .admin-header .logo-text,
    body.dark-mode .nav-link,
    body.dark-theme .nav-link,
    body.dark-mode .user-name,
    body.dark-theme .user-name {
        color: var(--cat-text-dark) !important;
    }

    body.dark-mode .logo-sub,
    body.dark-theme .logo-sub,
    body.dark-mode .user-role,
    body.dark-theme .user-role {
        color: var(--cat-text-muted-dark) !important;
    }

    /* ========================================= */

    /* LAYOUT */
    .admin-wrapper {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 1.5rem;
        animation: fadeIn 0.6s ease-out;
    }

    /* Header Halaman (Breadcrumb) */
    .page-header-local {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .ph-title h1 {
        font-size: 2rem;
        font-weight: 800;
        color: var(--cat-primary);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ph-breadcrumb {
        font-size: 0.9rem;
        color: var(--cat-text-muted);
    }

    body.dark-theme .ph-breadcrumb {
        color: var(--cat-text-muted-dark);
    }

    /* GRID UTAMA */
    .dashboard-layout {
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 2rem;
        align-items: start;
    }

    /* FORM CARD */
    .form-card {
        background-color: var(--cat-card);
        border-radius: var(--cat-radius);
        border: 1px solid var(--cat-border);
        box-shadow: var(--cat-shadow);
        padding: 1.5rem;
        position: sticky;
        top: 100px;
        transition: var(--cat-transition);
    }

    .form-title {
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-title i {
        color: var(--cat-primary);
    }

    .form-group {
        margin-bottom: 1.2rem;
    }

    .form-label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .form-control {
        width: 100%;
        padding: 0.8rem;
        border-radius: 10px;
        border: 1px solid var(--cat-border);
        background-color: var(--cat-bg);
        color: var(--cat-text);
        transition: 0.2s;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--cat-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .btn {
        padding: 0.8rem 1.5rem;
        border-radius: 50px;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-primary {
        background: var(--cat-primary);
        color: white;
        width: 100%;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
    }

    /* CARD LIST KATEGORI */
    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 1.5rem;
    }

    .cat-card {
        background-color: var(--cat-card);
        border: 1px solid var(--cat-border);
        border-radius: var(--cat-radius);
        box-shadow: var(--cat-shadow);
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        animation: slideUp 0.5s ease backwards;
    }

    .cat-card:hover {
        transform: translateY(-5px);
        border-color: var(--cat-primary);
    }

    .cat-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .cat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background-color: var(--cat-accent);
        color: var(--cat-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    body.dark-mode .cat-icon,
    body.dark-theme .cat-icon {
        background: var(--cat-accent-dark);
    }

    .cat-title {
        font-size: 1.1rem;
        font-weight: 700;
        margin: 0 0 5px 0;
    }

    .cat-desc {
        font-size: 0.85rem;
        color: var(--cat-text-muted);
        margin-bottom: 1rem;
        flex: 1;
        line-height: 1.5;
    }

    body.dark-theme .cat-desc {
        color: var(--cat-text-muted-dark);
    }

    .cat-slug {
        font-family: monospace;
        font-size: 0.75rem;
        background: rgba(0, 0, 0, 0.05);
        padding: 2px 6px;
        border-radius: 4px;
        display: inline-block;
        margin-top: auto;
        color: var(--cat-text-muted);
    }

    body.dark-mode .cat-slug,
    body.dark-theme .cat-slug {
        background: rgba(255, 255, 255, 0.1);
        color: #ccc;
    }

    .cat-actions {
        display: flex;
        gap: 8px;
        margin-top: 1.5rem;
        padding-top: 1rem;
        border-top: 1px solid var(--cat-border);
    }

    body.dark-mode .cat-actions,
    body.dark-theme .cat-actions {
        border-color: var(--cat-border-dark);
    }

    .btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--cat-border);
        color: var(--cat-text-muted);
        background: transparent;
        transition: 0.2s;
        cursor: pointer;
    }

    .btn-icon:hover {
        color: var(--cat-primary);
        border-color: var(--cat-primary);
        background: var(--cat-accent);
    }

    /* MODAL */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        animation: fadeIn 0.3s;
    }

    .modal-content {
        margin: 10% auto;
        width: 90%;
        max-width: 500px;
        animation: slideUp 0.4s;
    }

    .modal-close {
        position: absolute;
        top: 15px;
        right: 20px;
        color: var(--cat-text-muted);
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .modal-close:hover {
        color: var(--cat-primary);
    }

    /* ALERT */
    .alert {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    /* Animasi */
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
    @media (max-width: 992px) {
        .dashboard-layout {
            grid-template-columns: 1fr;
        }

        .form-card {
            position: static;
            margin-bottom: 2rem;
        }
    }

    @media (max-width: 576px) {
        .categories-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="admin-wrapper">
    <div class="page-header-local">
        <div class="ph-title">
            <h1><i class="fas fa-folder-open"></i> Manage Categories</h1>
        </div>
        <div class="ph-breadcrumb">
            Dashboard > Categories
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <div><?php foreach ($errors as $error) echo "<div>$error</div>"; ?></div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <div class="dashboard-layout">
        <div class="form-card">
            <div class="form-title">
                <i class="fas fa-plus-circle"></i> Add New Category
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label class="form-label" for="name">Name</label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Technology" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" placeholder="Optional..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Category</button>
            </form>
        </div>

        <div class="category-list-wrapper">
            <div class="form-title" style="margin-bottom: 1.5rem;">
                <i class="fas fa-list"></i> Existing Categories
            </div>
            <div class="categories-grid">
                <?php if (empty($categories)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: var(--cat-text-muted);">
                        <i class="fas fa-folder-open fa-3x" style="opacity:0.3; margin-bottom:1rem;"></i>
                        <p>No categories found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="cat-card">
                            <div>
                                <div class="cat-header">
                                    <div class="cat-icon"><i class="fas fa-folder"></i></div>
                                </div>
                                <h3 class="cat-title"><?php echo htmlspecialchars($category['name']); ?></h3>
                                <p class="cat-desc"><?php echo htmlspecialchars($category['description'] ?? ''); ?></p>
                                <span class="cat-slug">/<?php echo htmlspecialchars($category['slug']); ?></span>
                            </div>
                            <div class="cat-actions">
                                <button class="btn-icon" title="Edit" onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>', '<?php echo addslashes($category['description']); ?>')">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                    <button type="submit" class="btn-icon delete" title="Delete" onclick="return confirm('Delete this category?')"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="edit-modal" class="modal">
    <div class="modal-content">
        <span class="modal-close">&times;</span>
        <div class="form-title"><i class="fas fa-edit"></i> Edit Category</div>
        <form method="POST" action="" id="edit-form">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit-id">
            <div class="form-group">
                <label class="form-label" for="edit-name">Category Name</label>
                <input type="text" id="edit-name" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="edit-description">Description</label>
                <textarea id="edit-description" name="description" class="form-control" rows="4"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Update Category</button>
        </form>
    </div>
</div>

<script>
    // Modal Script
    const editModal = document.getElementById('edit-modal');
    const modalClose = document.querySelector('.modal-close');

    function editCategory(id, name, description) {
        document.getElementById('edit-id').value = id;
        document.getElementById('edit-name').value = name;
        document.getElementById('edit-description').value = description;
        editModal.style.display = 'block';
    }

    modalClose.addEventListener('click', () => {
        editModal.style.display = 'none';
    });
    window.addEventListener('click', (e) => {
        if (e.target === editModal) editModal.style.display = 'none';
    });
</script>

<?php require_once '../partials/footer.php'; ?>