<?php
ob_start(); // START OUTPUT BUFFERING DI AWAL
require_once '../config.php';
require_once '../partials/header.php';

requireAdmin();

// Set page title for the header
$pageTitle = 'Hapus Artikel';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $db = getDB();

    // Get article details
    $stmt = $db->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    $article = $stmt->fetch();

    if (!$article) {
        $_SESSION['error_message'] = 'Artikel tidak ditemukan';
        header('Location: articles_list.php');
        exit;
    }

    // Handle delete confirmation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
        // Verify CSRF token
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!validateCSRFToken($csrf_token)) {
            $_SESSION['error_message'] = 'Token CSRF tidak valid';
            header('Location: articles_list.php');
            exit;
        }

        try {
            $db->beginTransaction();

            // Delete from article_tags (many-to-many relationship)
            $stmt = $db->prepare('DELETE FROM article_tags WHERE article_id = ?');
            $stmt->execute([$id]);

            // Delete comments associated with the article
            $stmt = $db->prepare('DELETE FROM comments WHERE article_id = ?');
            $stmt->execute([$id]);

            // Delete likes associated with the article
            $stmt = $db->prepare('DELETE FROM likes WHERE article_id = ?');
            $stmt->execute([$id]);

            // Delete favorites associated with the article
            $stmt = $db->prepare('DELETE FROM favorites WHERE article_id = ?');
            $stmt->execute([$id]);

            // Delete the article itself
            $stmt = $db->prepare('DELETE FROM articles WHERE id = ?');
            $stmt->execute([$id]);

            $db->commit();

            // Log the deletion
            if (function_exists('logAdminActivity')) {
                logAdminActivity('delete_article', 'Menghapus artikel: ' . $article['title']);
            }

            // Delete featured image if exists
            if (!empty($article['featured_image'])) {
                $image_path = '../../' . ltrim($article['featured_image'], '/');
                if (file_exists($image_path) && is_file($image_path)) {
                    @unlink($image_path);
                }
            }

            // Clear output buffer before redirect
            ob_end_clean();

            // Redirect to articles list with success message
            $_SESSION['success_message'] = 'Artikel "' . htmlspecialchars($article['title']) . '" berhasil dihapus!';
            header('Location: articles_list.php');
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error_message'] = 'Gagal menghapus artikel: ' . $e->getMessage();
            header('Location: articles_list.php');
            exit;
        }
    }
} else {
    header('Location: articles_list.php');
    exit;
}
?>

<div class="admin-container" style="max-width: 600px; margin: 2rem auto; padding: 0 1rem;">
    <style>
        .admin-container {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --bg: #ffffff;
            --surface: #ffffff;
            --text: #1f2937;
            --text-muted: #6b7280;
            --border: #e5e7eb;
            --radius: 0.5rem;
        }

        body.dark-mode .admin-container {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --bg: #111827;
            --surface: #1f2937;
            --text: #f9fafb;
            --text-muted: #d1d5db;
            --border: #374151;
        }

        .delete-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .delete-icon {
            font-size: 3rem;
            color: #ef4444;
            margin-bottom: 1rem;
        }

        .delete-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 1rem;
        }

        .delete-message {
            color: var(--text-muted);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .article-info {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: var(--radius);
            padding: 1rem;
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .article-title {
            font-weight: 600;
            color: var(--text);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .article-meta {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .article-meta div {
            margin-bottom: 4px;
        }

        .delete-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border-radius: var(--radius);
            font-weight: 500;
            font-size: 1rem;
            text-decoration: none;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            min-width: 180px;
            justify-content: center;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
            border: 1px solid #ef4444;
        }

        .btn-danger:hover {
            background: #dc2626;
            border-color: #dc2626;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--border);
            transform: translateY(-1px);
        }

        .warning-note {
            color: #ef4444;
            font-size: 0.9rem;
            margin-top: 1rem;
            font-style: italic;
            text-align: left;
            padding: 10px;
            background: rgba(239, 68, 68, 0.05);
            border-radius: 6px;
        }

        .stats-summary {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }

        .stat-item {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 8px;
            text-align: center;
        }

        .stat-value {
            font-weight: bold;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        @media (max-width: 768px) {
            .delete-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>

    <div class="delete-card">
        <div class="delete-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>

        <h2 class="delete-title">Konfirmasi Penghapusan</h2>

        <p class="delete-message">
            Anda akan menghapus artikel secara permanen. Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="article-info">
            <div class="article-title"><?php echo htmlspecialchars($article['title']); ?></div>
            <div class="article-meta">
                <div><i class="far fa-calendar"></i> Dibuat: <?php echo date('d M Y H:i', strtotime($article['created_at'])); ?></div>
                <div><i class="far fa-clock"></i> Diupdate: <?php echo date('d M Y H:i', strtotime($article['updated_at'])); ?></div>
                <div><i class="fas fa-eye"></i> Views: <?php echo number_format($article['views']); ?></div>
                <div><i class="fas fa-clock"></i> Waktu baca: <?php echo $article['reading_time']; ?> menit</div>
                <?php if ($article['published_at']): ?>
                    <div><i class="fas fa-paper-plane"></i> Diterbitkan: <?php echo date('d M Y H:i', strtotime($article['published_at'])); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Summary -->
        <?php
        // Get additional stats
        $stats = [
            'likes' => $db->prepare('SELECT COUNT(*) FROM likes WHERE article_id = ?'),
            'comments' => $db->prepare('SELECT COUNT(*) FROM comments WHERE article_id = ?'),
            'favorites' => $db->prepare('SELECT COUNT(*) FROM favorites WHERE article_id = ?'),
            'tags' => $db->prepare('SELECT COUNT(*) FROM article_tags WHERE article_id = ?')
        ];

        foreach ($stats as $key => $stmt) {
            $stmt->execute([$id]);
            $stats[$key] = $stmt->fetchColumn();
        }
        ?>

        <div class="stats-summary">
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['likes']; ?></div>
                <div class="stat-label">Likes</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['comments']; ?></div>
                <div class="stat-label">Komentar</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['favorites']; ?></div>
                <div class="stat-label">Favorit</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['tags']; ?></div>
                <div class="stat-label">Tags</div>
            </div>
        </div>

        <p class="warning-note">
            <i class="fas fa-exclamation-circle"></i>
            Semua data terkait (<?php echo $stats['likes'] + $stats['comments'] + $stats['favorites'] + $stats['tags']; ?> records) juga akan dihapus.
            <?php if (!empty($article['featured_image'])): ?>
                Gambar featured juga akan dihapus dari server.
            <?php endif; ?>
        </p>

        <form method="POST" class="delete-form">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <div class="delete-actions">
                <button type="submit" name="confirm_delete" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus artikel ini secara permanen? Tindakan ini TIDAK DAPAT DIBATALKAN!')">
                    <i class="fas fa-trash"></i> Ya, Hapus Artikel
                </button>
                <a href="articles_list.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<?php
ob_end_flush();
require_once '../partials/footer.php';
?>