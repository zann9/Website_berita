<?php
/* FILE: profile.php
   FITUR: Manajemen Profil, History, Hapus Komentar, Unlike, Unfavorite.
*/

// 1. PANGGIL CONFIG GLOBAL (Jangan mendefinisikan ulang koneksi/fungsi di sini)
require_once '../config.php';

// Pastikan fungsi helper tersedia dari config.php
// Jika config.php Anda tidak otomatis memulai sesi, uncomment baris di bawah:
if (session_status() == PHP_SESSION_NONE) session_start();

// 2. CEK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location:index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = getDB(); // Menggunakan fungsi dari config.php Anda
$messages = [];

// 3. LOGIKA POST REQUEST (HANDLER AKSI)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        // A. UPDATE PROFIL
        if ($action === 'update_profile') {
            $fullName = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $newPass = $_POST['new_password'];

            $sql = "UPDATE users SET full_name = ?, email = ?";
            $params = [$fullName, $email];

            if (!empty($newPass)) {
                $sql .= ", password = ?";
                $params[] = password_hash($newPass, PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id = ?";
            $params[] = $user_id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $messages[] = ['type' => 'success', 'text' => 'Profil berhasil diperbarui.'];
        }

        // B. HAPUS KOMENTAR
        elseif ($action === 'delete_comment') {
            $commentId = $_POST['item_id'];
            $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ? AND user_id = ?");
            $stmt->execute([$commentId, $user_id]);
            $messages[] = ['type' => 'success', 'text' => 'Komentar berhasil dihapus.'];
        }

        // C. UNLIKE ARTIKEL
        elseif ($action === 'unlike_article') {
            $articleId = $_POST['item_id'];
            $stmt = $pdo->prepare("DELETE FROM likes WHERE article_id = ? AND user_id = ?");
            $stmt->execute([$articleId, $user_id]);
            $messages[] = ['type' => 'success', 'text' => 'Artikel berhasil di-unlike.'];
        }

        // D. HAPUS FAVORIT
        elseif ($action === 'unfavorite_article') {
            $articleId = $_POST['item_id'];
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE article_id = ? AND user_id = ?");
            $stmt->execute([$articleId, $user_id]);
            $messages[] = ['type' => 'success', 'text' => 'Artikel dihapus dari favorit.'];
        }

        // E. UPLOAD AVATAR
        elseif ($action === 'upload_avatar') {
            if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === 0) {
                $file = $_FILES['avatar_file'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png']) && $file['size'] <= 2000000) {
                    $uploadDir = 'uploads/avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                    $filename = 'u' . $user_id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                        $webPath = '/' . $uploadDir . $filename;
                        $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$webPath, $user_id]);
                        $messages[] = ['type' => 'success', 'text' => 'Avatar berhasil diganti.'];
                    }
                } else {
                    $messages[] = ['type' => 'error', 'text' => 'Format salah atau file terlalu besar (Max 2MB).'];
                }
            }
        }
    } catch (Exception $e) {
        $messages[] = ['type' => 'error', 'text' => 'Error: ' . $e->getMessage()];
    }
}

// 4. AMBIL DATA USER & LIST
// User Info
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch();

// Statistik
$stats = [
    'articles' => $pdo->query("SELECT COUNT(*) FROM articles WHERE author_id = $user_id")->fetchColumn(),
    'comments' => $pdo->query("SELECT COUNT(*) FROM comments WHERE user_id = $user_id")->fetchColumn(),
    'likes'    => $pdo->query("SELECT COUNT(*) FROM likes WHERE user_id = $user_id")->fetchColumn(),
    'favorites' => $pdo->query("SELECT COUNT(*) FROM favorites WHERE user_id = $user_id")->fetchColumn()
];

// List Data
$histories = $pdo->query("SELECT * FROM admin_logs WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10")->fetchAll();
$liked = $pdo->query("SELECT l.article_id, a.title, l.created_at FROM likes l JOIN articles a ON l.article_id = a.id WHERE l.user_id = $user_id ORDER BY l.created_at DESC")->fetchAll();
$favorites = $pdo->query("SELECT f.article_id, a.title, f.created_at FROM favorites f JOIN articles a ON f.article_id = a.id WHERE f.user_id = $user_id ORDER BY f.created_at DESC")->fetchAll();
$comments = $pdo->query("SELECT c.id, c.content, c.created_at, a.title FROM comments c JOIN articles a ON c.article_id = a.id WHERE c.user_id = $user_id ORDER BY c.created_at DESC")->fetchAll();

// Setup Judul Halaman (Digunakan oleh header.php)
$pageTitle = "Profil " . sanitize($user['full_name']);

// 5. TAMPILAN (VIEW)
require_once '../partials/header.php';
?>

<style>
    /* Variabel Tema: Putih-Merah (Light) & Hitam-Merah (Dark) */
    :root {
        --primary-red: #ff0000;
        --primary-red-dark: #cc0000;
        --secondary-red: #ffcccc;
        --text-primary: #000000;
        --text-secondary: #666666;
        --bg-primary: #ffffff;
        --bg-secondary: #f8f8f8;
        --border-color: #dddddd;
        --shadow-color: rgba(0, 0, 0, 0.1);
        --card-bg: #ffffff;
        --transition: all 0.3s ease;
        --font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body.dark-theme {
        --primary-red: #ff0000;
        --primary-red-dark: #ff3333;
        --secondary-red: #660000;
        --text-primary: #ffffff;
        --text-secondary: #cccccc;
        --bg-primary: #1a1a1a;
        --bg-secondary: #262626;
        --border-color: #404040;
        --shadow-color: rgba(0, 0, 0, 0.5);
        --card-bg: #333333;
    }

    body {
        background-color: var(--bg-primary);
        color: var(--text-primary);
        font-family: var(--font-family);
        line-height: 1.6;
        margin: 0;
        padding: 0;
        transition: var(--transition);
    }

    /* Container Utama - Layout Responsif */
    .profile-wrapper {
        max-width: 1400px;
        margin: 40px auto;
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 40px;
    }

    @media (min-width: 768px) {
        .profile-wrapper {
            flex-direction: row;
            gap: 60px;
        }
    }

    /* Sidebar - Posisi Kanan untuk Desain Baru */
    .profile-sidebar {
        flex: 1 1 300px;
        display: flex;
        flex-direction: column;
        gap: 30px;
        order: 2;
        /* Pindah ke kanan di desktop */
    }

    @media (max-width: 767px) {
        .profile-sidebar {
            order: 1;
            /* Di mobile, sidebar di atas */
        }
    }

    /* Card Modern dengan Shadow Lembut */
    .modern-card {
        background-color: var(--card-bg);
        border-radius: 20px;
        box-shadow: 0 10px 30px var(--shadow-color);
        padding: 30px;
        transition: var(--transition);
        border: 1px solid var(--border-color);
    }

    .modern-card:hover {
        box-shadow: 0 15px 40px var(--shadow-color);
    }

    /* Foto Profil - Dipusatkan dengan Efek Modern */
    .avatar-section {
        text-align: center;
    }

    .avatar-card {
        position: relative;
        width: 200px;
        height: 200px;
        margin: 0 auto 20px;
        border-radius: 50%;
        overflow: hidden;
        border: 5px solid var(--primary-red);
        box-shadow: 0 5px 20px rgba(255, 0, 0, 0.2);
        transition: var(--transition);
    }

    .avatar-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-card:hover {
        transform: scale(1.05);
    }

    .user-details {
        margin-bottom: 30px;
    }

    .user-name {
        font-size: 28px;
        font-weight: bold;
        margin: 0;
    }

    .user-username {
        font-size: 18px;
        color: var(--text-secondary);
    }

    /* Statistik - Grid Proporsional */
    .stats-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
        gap: 20px;
    }

    .stat-card {
        background-color: var(--bg-secondary);
        border-radius: 15px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 5px 15px var(--shadow-color);
        transition: var(--transition);
    }

    .stat-card:hover {
        background-color: var(--secondary-red);
        color: var(--primary-red-dark);
    }

    .stat-value {
        font-size: 24px;
        font-weight: bold;
    }

    .stat-label {
        font-size: 14px;
        color: var(--text-secondary);
    }

    /* Logout Button */
    .logout-button {
        background-color: var(--primary-red);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 15px;
        font-size: 16px;
        cursor: pointer;
        transition: var(--transition);
        text-align: center;
        display: block;
    }

    .logout-button:hover {
        background-color: var(--primary-red-dark);
    }

    /* Main Content - Kiri */
    .profile-main-content {
        flex: 2;
        display: flex;
        flex-direction: column;
        gap: 40px;
        order: 1;
    }

    @media (max-width: 767px) {
        .profile-main-content {
            order: 2;
        }
    }

    /* Tab Navigation - Modern Horizontal */
    .tab-navigation {
        display: flex;
        justify-content: center;
        gap: 30px;
        margin-bottom: 30px;
        flex-wrap: wrap;
    }

    .tab-button {
        padding: 10px 25px;
        border-radius: 30px;
        background-color: var(--bg-secondary);
        color: var(--text-primary);
        cursor: pointer;
        transition: var(--transition);
        font-weight: bold;
    }

    .tab-button.active {
        background-color: var(--primary-red);
        color: #ffffff;
    }

    .tab-button:hover {
        background-color: var(--primary-red);
        color: #ffffff;
    }

    /* Tab Content */
    .tab-panel {
        display: none;
    }

    .tab-panel.active {
        display: block;
    }

    /* List Items - Card Style */
    .list-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .list-card {
        background-color: var(--card-bg);
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 20px var(--shadow-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: var(--transition);
    }

    .list-card:hover {
        transform: translateY(-5px);
    }

    .list-info {
        flex: 1;
    }

    .list-title {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .list-description {
        font-size: 14px;
        color: var(--text-secondary);
    }

    .action-button {
        background-color: var(--primary-red);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        cursor: pointer;
        transition: var(--transition);
    }

    .action-button:hover {
        background-color: var(--primary-red-dark);
    }

    /* Form Settings */
    .settings-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .form-field {
        display: flex;
        flex-direction: column;
    }

    .form-label {
        font-size: 16px;
        margin-bottom: 10px;
        font-weight: bold;
    }

    .form-input {
        padding: 15px;
        border-radius: 10px;
        border: 1px solid var(--border-color);
        background-color: var(--bg-secondary);
        color: var(--text-primary);
        transition: var(--transition);
    }

    .form-input:focus {
        border-color: var(--primary-red);
        outline: none;
    }

    .submit-button {
        background-color: var(--primary-red);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 15px;
        font-size: 18px;
        cursor: pointer;
        transition: var(--transition);
    }

    .submit-button:hover {
        background-color: var(--primary-red-dark);
    }

    /* Upload Avatar Section */
    .upload-section {
        background-color: var(--bg-secondary);
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 30px;
    }

    .upload-form {
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .upload-input {
        flex: 1;
    }

    .upload-button {
        background-color: var(--primary-red);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        padding: 15px 30px;
        cursor: pointer;
    }

    /* Alert Messages */
    .alert-message {
        padding: 20px;
        border-radius: 15px;
        margin-bottom: 20px;
    }

    .alert-success {
        background-color: #ccffcc;
        color: #006600;
    }

    .alert-error {
        background-color: #ffcccc;
        color: #660000;
    }

    /* Empty State */
    .empty-message {
        text-align: center;
        color: var(--text-secondary);
        font-size: 18px;
        padding: 40px;
    }

    /* Toggle Dark Mode */
    .theme-toggle-wrapper {
        position: fixed;
        bottom: 40px;
        right: 40px;
        z-index: 1000;
    }

    .theme-toggle-button {
        background-color: var(--primary-red);
        color: #ffffff;
        border: none;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        transition: var(--transition);
    }

    .theme-toggle-button:hover {
        background-color: var(--primary-red-dark);
    }

    /* Responsif Tablet/Mobile */
    @media (max-width: 1024px) {
        .profile-wrapper {
            padding: 15px;
        }

        .avatar-card {
            width: 150px;
            height: 150px;
        }

        .stats-section {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 480px) {
        .tab-navigation {
            flex-direction: column;
            gap: 10px;
        }

        .upload-form {
            flex-direction: column;
        }

        .theme-toggle-wrapper {
            bottom: 20px;
            right: 20px;
        }

        .theme-toggle-button {
            width: 50px;
            height: 50px;
            font-size: 20px;
        }
    }
</style>

<div class="profile-wrapper">

    <!-- Main Content - Kiri: Tabs & Panels -->
    <section class="profile-main-content">

        <!-- Messages/Alerts -->
        <?php foreach ($messages as $msg): ?>
            <div class="alert-message alert-<?php echo $msg['type']; ?>">
                <?php echo $msg['text']; ?>
            </div>
        <?php endforeach; ?>

        <!-- Tab Navigation -->
        <nav class="tab-navigation">
            <button class="tab-button active" onclick="showTab(event, 'liked')">Disukai</button>
            <button class="tab-button" onclick="showTab(event, 'favorites')">Favorit</button>
            <button class="tab-button" onclick="showTab(event, 'comments')">Komentar</button>
            <button class="tab-button" onclick="showTab(event, 'settings')">Edit Profil</button>
        </nav>

        <div id="liked" class="tab-panel active">
            <div class="modern-card">
                <h3>Artikel yang Anda Sukai</h3>
                <?php if (empty($liked)): ?>
                    <p class="empty-message">Belum ada artikel disukai.</p>
                <?php else: ?>
                    <div class="list-container">
                        <?php foreach ($liked as $item): ?>
                            <div class="list-card">
                                <div class="list-info">
                                    <span class="list-title"><?php echo sanitize($item['title']); ?></span>
                                    <p class="list-description">Dilike pada <?php echo formatDate($item['created_at']); ?></p>
                                </div>
                                <form method="POST" onsubmit="return confirm('Hapus like?');">
                                    <input type="hidden" name="action" value="unlike_article">
                                    <input type="hidden" name="item_id" value="<?php echo $item['article_id']; ?>">
                                    <button type="submit" class="action-button"><i class="fas fa-heart-broken"></i> Unlike</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="favorites" class="tab-panel">
            <div class="modern-card">
                <h3>Artikel Favorit</h3>
                <?php if (empty($favorites)): ?>
                    <p class="empty-message">Belum ada favorit.</p>
                <?php else: ?>
                    <div class="list-container">
                        <?php foreach ($favorites as $item): ?>
                            <div class="list-card">
                                <div class="list-info">
                                    <span class="list-title"><?php echo sanitize($item['title']); ?></span>
                                    <p class="list-description">Difavoritkan pada <?php echo formatDate($item['created_at']); ?></p>
                                </div>
                                <form method="POST" onsubmit="return confirm('Hapus dari favorit?');">
                                    <input type="hidden" name="action" value="unfavorite_article">
                                    <input type="hidden" name="item_id" value="<?php echo $item['article_id']; ?>">
                                    <button type="submit" class="action-button"><i class="fas fa-trash"></i> Hapus</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="comments" class="tab-panel">
            <div class="modern-card">
                <h3>Komentar Anda</h3>
                <?php if (empty($comments)): ?>
                    <p class="empty-message">Belum ada komentar.</p>
                <?php else: ?>
                    <div class="list-container">
                        <?php foreach ($comments as $item): ?>
                            <div class="list-card">
                                <div class="list-info">
                                    <span class="list-title">"<?php echo sanitize($item['content']); ?>"</span>
                                    <p class="list-description">di artikel <b><?php echo sanitize($item['title']); ?></b> &bull; <?php echo formatDate($item['created_at']); ?></p>
                                </div>
                                <form method="POST" onsubmit="return confirm('Hapus komentar ini secara permanen?');">
                                    <input type="hidden" name="action" value="delete_comment">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="action-button"><i class="fas fa-trash-alt"></i> Hapus</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="settings" class="tab-panel">
            <div class="modern-card">
                <div class="upload-section">
                    <h4>Ganti Foto Profil</h4>
                    <form method="POST" enctype="multipart/form-data" class="upload-form">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input type="file" name="avatar_file" class="upload-input form-input">
                        <button type="submit" class="upload-button">Upload</button>
                    </form>
                </div>

                <h3>Informasi Akun</h3>
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-field">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="full_name" class="form-input" value="<?php echo sanitize($user['full_name']); ?>">
                    </div>

                    <div class="form-field">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" value="<?php echo sanitize($user['email']); ?>" required>
                    </div>

                    <div class="form-field">
                        <label class="form-label">Password Baru (Opsional)</label>
                        <input type="password" name="new_password" class="form-input" placeholder="Kosongkan jika tidak ingin mengganti">
                    </div>

                    <button type="submit" class="submit-button">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Sidebar - Kanan: Avatar, Stats, Logout -->
    <aside class="profile-sidebar">
        <div class="avatar-section">
            <div class="avatar-card">
                <?php
                $avatar = $user['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']);
                if (strpos($avatar, 'http') === false) $avatar = ltrim($avatar, '/');
                ?>
                <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Avatar">
            </div>
        </div>

        <div class="user-details">
            <h2 class="user-name"><?php echo sanitize($user['full_name']); ?></h2>
            <span class="user-username">@<?php echo sanitize($user['username']); ?></span>
        </div>

        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['articles']; ?></div>
                <div class="stat-label">Artikel</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['comments']; ?></div>
                <div class="stat-label">Komen</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['likes']; ?></div>
                <div class="stat-label">Likes</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['favorites']; ?></div>
                <div class="stat-label">Favs</div>
            </div>
        </div>

        <a href="logout.php" class="logout-button">Logout</a>
    </aside>
</div>


<script>
    // Fungsi Switch Tab
    function showTab(evt, tabId) {
        const tabs = document.querySelectorAll('.tab-panel');
        tabs.forEach(tab => tab.classList.remove('active'));

        const buttons = document.querySelectorAll('.tab-button');
        buttons.forEach(btn => btn.classList.remove('active'));

        document.getElementById(tabId).classList.add('active');
        evt.currentTarget.classList.add('active');
    }

    // Toggle Dark Mode
    const toggleButton = document.getElementById('theme-toggle');
    toggleButton.addEventListener('click', () => {
        document.body.classList.toggle('dark-theme');
        const isDark = document.body.classList.contains('dark-theme');
        toggleButton.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
    });
    // Auto-load tema dari cookie/localStorage
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.body.classList.add('dark-theme');
    }

    // Toggle langsung tanpa refresh
    document.getElementById('theme-toggle')?.addEventListener('click', function() {
        document.body.classList.toggle('dark-theme');
        const isDark = document.body.classList.contains('dark-theme');
        this.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
</script>

<?php require_once '../partials/footer.php'; ?>