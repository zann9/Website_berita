<?php
// FILE: login_admin.php
// Login KHUSUS Administrator (User Biasa DITOLAK)

require_once 'config.php';

// 1. CEK SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. REDIRECT JIKA SUDAH LOGIN
if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Jika role admin, ke dashboard
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'super_admin') {
        header('Location: admin/dashboard.php');
        exit;
    } else {
        // Jika user biasa coba masuk halaman ini, lempar ke home
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Admin Login';
$pageDescription = 'Secure login for Wakanda Blog administrators';
$errors = [];
$success = '';

// 3. PROSES LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Token keamanan tidak valid. Silakan refresh.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            $errors[] = 'Mohon isi username dan password.';
        } else {
            $db = getDB();
            $ip = $_SERVER['REMOTE_ADDR'];

            // Cek Rate Limit (Brute Force Protection)
            $stmt = $db->prepare('SELECT COUNT(*) as attempts FROM login_attempts WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) AND success = FALSE');
            $stmt->execute([$ip]);
            $attempts_data = $stmt->fetch();

            if ($attempts_data && $attempts_data['attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $errors[] = 'Terlalu banyak percobaan gagal. Tunggu 15 menit.';
            } else {
                // --- QUERY UTAMA (HANYA CARI ADMIN) ---
                // Kita tambahkan filter AND role IN ('admin', 'super_admin') agar user biasa tidak ditemukan
                $stmt = $db->prepare('
                    SELECT id, username, email, password, full_name, role, is_active, login_attempts 
                    FROM users 
                    WHERE (username = ? OR email = ?) 
                    AND role IN ("admin", "super_admin") 
                    AND is_active = 1
                ');
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    // Jika user tidak ketemu (berarti username salah ATAU dia bukan admin)
                    $errors[] = 'Akun admin tidak ditemukan atau password salah.';
                    // Log failed
                    $db->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, 0)')->execute([$username, $ip]);
                } elseif (!password_verify($password, $user['password'])) {
                    // Password Salah
                    $errors[] = 'Password salah.';
                    // Update attempts
                    $db->prepare('UPDATE users SET login_attempts = login_attempts + 1 WHERE id = ?')->execute([$user['id']]);
                    $db->prepare('INSERT INTO login_attempts (username, ip_address, success, user_id) VALUES (?, ?, 0, ?)')->execute([$username, $ip, $user['id']]);
                } else {
                    // --- LOGIN SUKSES ---

                    // Reset attempts
                    $db->prepare('UPDATE users SET login_attempts = 0, last_login = NOW() WHERE id = ?')->execute([$user['id']]);
                    $db->prepare('INSERT INTO login_attempts (username, ip_address, success, user_id) VALUES (?, ?, 1, ?)')->execute([$username, $ip, $user['id']]);

                    // Set Session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role']; // Pasti 'admin' atau 'super_admin' karena query di atas
                    $_SESSION['full_name'] = $user['full_name'] ?: $user['username'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_type'] = 'admin';

                    // Remember Me
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60);
                        setcookie('remember_token', $token, $expiry, '/', '', true, true);
                        $db->prepare('INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)')->execute([$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', $expiry)]);
                    }

                    // Redirect ke Admin Dashboard
                    header('Location: admin/dashboard.php');
                    exit;
                }
            }
        }
    }
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
require_once 'partials/header.php';
?>

<style>
    /* VARIABLES */
    :root {
        --admin-primary: #dc2626;
        --admin-dark: #991b1b;
        --admin-bg-light: #fef2f2;
        --admin-bg-dark: #0a0a0a;
        --admin-card-light: #ffffff;
        --admin-card-dark: #171717;
        --admin-text-light: #1f2937;
        --admin-text-dark: #f3f4f6;
        --admin-text-muted: #6b7280;
        --admin-border: #e5e7eb;
        --admin-border-dark: #262626;
        --admin-radius: 16px;
    }

    /* GLOBAL LAYOUT */
    body {
        display: block !important;
        min-height: 100vh;
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
        font-family: 'Inter', sans-serif;
    }

    body.dark-mode {
        background: linear-gradient(135deg, #0a0a0a 0%, #171717 100%);
    }

    /* WRAPPER */
    .admin-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 80px);
        padding: 3rem 1rem;
        position: relative;
    }

    /* BACKGROUND DECOR */
    .bg-shape {
        position: absolute;
        border-radius: 50%;
        filter: blur(90px);
        z-index: 0;
        pointer-events: none;
        opacity: 0.6;
    }

    .shape-1 {
        width: 400px;
        height: 400px;
        background: rgba(220, 38, 38, 0.1);
        top: -5%;
        left: -10%;
    }

    .shape-2 {
        width: 300px;
        height: 300px;
        background: rgba(185, 28, 28, 0.15);
        bottom: -5%;
        right: -5%;
    }

    /* CARD DESIGN */
    .admin-card {
        background: var(--admin-card-light);
        width: 100%;
        max-width: 450px;
        padding: 2.5rem;
        border-radius: var(--admin-radius);
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.1);
        border: 1px solid var(--admin-border);
        position: relative;
        z-index: 10;
        animation: slideUpFade 0.6s ease-out;
    }

    body.dark-mode .admin-card {
        background: var(--admin-card-dark);
        border-color: var(--admin-border-dark);
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
    }

    /* HEADER */
    .card-header-visual {
        text-align: center;
        margin-bottom: 2rem;
    }

    .brand-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--admin-primary), #991b1b);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 1rem;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
        cursor: pointer;
        transition: transform 0.1s ease;
    }

    .brand-icon:active {
        transform: scale(0.95);
    }

    .admin-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
        background: linear-gradient(to right, var(--admin-primary), #7f1d1d);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    body.dark-mode .admin-title {
        background: linear-gradient(to right, #f87171, #ef4444);
        -webkit-background-clip: text;
    }

    .admin-subtitle {
        color: var(--admin-text-muted);
        font-size: 0.95rem;
        margin-top: 0.5rem;
    }

    body.dark-mode .admin-subtitle {
        color: #9ca3af;
    }

    /* FORM ELEMENTS */
    .form-group-adm {
        margin-bottom: 1.25rem;
        text-align: left;
    }

    .form-label-adm {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        color: var(--admin-text-light);
    }

    body.dark-mode .form-label-adm {
        color: #e5e5e5;
    }

    .input-box {
        position: relative;
    }

    .form-control-adm {
        width: 100%;
        padding: 0.8rem 1rem 0.8rem 2.8rem;
        border-radius: 12px;
        border: 1px solid var(--admin-border);
        background: #f9fafb;
        color: var(--admin-text-light);
        font-size: 1rem;
        transition: 0.2s;
    }

    body.dark-mode .form-control-adm {
        background: #262626;
        border-color: var(--admin-border-dark);
        color: white;
    }

    .form-control-adm:focus {
        outline: none;
        border-color: var(--admin-primary);
        background: white;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
    }

    body.dark-mode .form-control-adm:focus {
        background: #0a0a0a;
    }

    .input-icon-adm {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--admin-text-muted);
        font-size: 1.1rem;
        pointer-events: none;
    }

    .toggle-pass {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--admin-text-muted);
        cursor: pointer;
    }

    /* BUTTONS */
    .btn-adm {
        width: 100%;
        padding: 0.9rem;
        background: linear-gradient(135deg, var(--admin-primary), #991b1b);
        color: white;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 1rem;
    }

    .btn-adm:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(220, 38, 38, 0.4);
    }

    /* FOOTER */
    .card-footer-adm {
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid var(--admin-border);
        text-align: center;
        font-size: 0.9rem;
        color: var(--admin-text-muted);
    }

    body.dark-mode .card-footer-adm {
        border-color: var(--admin-border-dark);
        color: #9ca3af;
    }

    .adm-link {
        color: var(--admin-text-muted);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .adm-link:hover {
        color: var(--admin-primary);
    }

    /* ALERTS */
    .alert-box {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    body.dark-mode .alert-error {
        background: rgba(153, 27, 27, 0.2);
        border-color: #7f1d1d;
        color: #fca5a5;
    }

    /* ANIMATIONS */
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-5px);
        }

        75% {
            transform: translateX(5px);
        }
    }

    .shake-anim {
        animation: shake 0.3s ease-in-out;
    }

    @media (max-width: 480px) {
        .admin-card {
            padding: 1.5rem;
        }
    }
</style>

<div class="admin-wrapper">
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="admin-card">

        <div class="card-header-visual">
            <div class="brand-icon" id="secretRegisterTrigger" title="Admin Login">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1 class="admin-title">Admin Access</h1>
            <p class="admin-subtitle">Secure gateway for administrators</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-box alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" id="adminForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group-adm">
                <label class="form-label-adm">Username / Email</label>
                <div class="input-box">
                    <i class="fas fa-user input-icon-adm"></i>
                    <input type="text" class="form-control-adm" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" placeholder="admin_user" required autofocus>
                </div>
            </div>

            <div class="form-group-adm">
                <label class="form-label-adm">Password</label>
                <div class="input-box">
                    <i class="fas fa-lock input-icon-adm"></i>
                    <input type="password" class="form-control-adm" id="password" name="password" placeholder="••••••••" required>
                    <button type="button" class="toggle-pass" id="togglePass"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <div class="options-row" style="display:flex; justify-content:space-between; margin-bottom:1.5rem; font-size:0.9rem;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; color:var(--admin-text-muted);">
                    <input type="checkbox" name="remember" style="accent-color: var(--admin-primary);"> Remember me
                </label>
            </div>

            <button type="submit" class="btn-adm" id="loginBtn">
                Secure Login <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div class="card-footer-adm">
            <a href="index.php" class="back-home">
                <i class="fas fa-arrow-left"></i> Back to Homepage
            </a>
            <div style="margin-top: 10px; font-size: 0.8rem; opacity: 0.7;">
                <i class="fas fa-lock me-1"></i> End-to-end Encrypted
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. TRIGGER RAHASIA (10x Klik -> Register Admin)
        const trigger = document.getElementById('secretRegisterTrigger');
        let clickCount = 0;
        let clickTimer;

        if (trigger) {
            trigger.addEventListener('click', function() {
                clickCount++;

                // Efek visual saat diklik
                trigger.classList.add('shake-anim');
                setTimeout(() => trigger.classList.remove('shake-anim'), 300);

                clearTimeout(clickTimer);
                clickTimer = setTimeout(() => {
                    clickCount = 0;
                }, 2000); // Reset dalam 2 detik

                if (clickCount >= 10) {
                    trigger.style.background = '#22c55e'; // Ubah warna jadi hijau
                    setTimeout(() => {
                        window.location.href = 'registeradmin.php';
                    }, 400);
                }
            });
        }

        // 2. Toggle Password
        const toggleBtn = document.getElementById('togglePass');
        const passInput = document.getElementById('password');

        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', () => {
                const type = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passInput.setAttribute('type', type);
                toggleBtn.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }

        // 3. Loading State
        const form = document.getElementById('adminForm');
        const btn = document.getElementById('loginBtn');
        if (form) {
            form.addEventListener('submit', () => {
                if (form.checkValidity()) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
                    btn.style.opacity = '0.8';
                    btn.style.pointerEvents = 'none';
                }
            });
        }

        // 4. Auto Dark Mode Logic
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            // Optional: document.body.classList.add('dark-mode');
        }
    });
</script>

<?php require_once 'partials/footer.php'; ?>