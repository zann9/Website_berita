<?php
// FILE: login_user.php

// 1. CONFIG & SESSION (Wajib Paling Atas)
require_once 'config.php';

// Cek session manual jika config.php belum menjalankannya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. LOGIKA REDIRECT (Wajib Sebelum Include Header)
// Cek apakah user sudah login. Jika ya, lempar ke index.
if (isLoggedIn()) {
    $redirect = $_SESSION['redirect_url'] ?? 'index.php';
    unset($_SESSION['redirect_url']);
    header('Location: ' . $redirect);
    exit;
}

$pageTitle = 'User Login';
$pageDescription = 'Login to access full articles and features';
$errors = [];
$success = '';

// 3. LOGIKA PROSES LOGIN (POST)
// Ini juga harus sebelum header, karena jika sukses login, kita redirect.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            $errors[] = 'Please fill in all fields';
        } else {
            $db = getDB();
            $ip = $_SERVER['REMOTE_ADDR'];

            // Cek login attempts
            $stmt = $db->prepare('
                SELECT COUNT(*) as attempts 
                FROM login_attempts 
                WHERE ip_address = ? 
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                AND success = FALSE
            ');
            $stmt->execute([$ip]);
            $attempts_data = $stmt->fetch();

            if ($attempts_data && $attempts_data['attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $errors[] = 'Too many login attempts. Please try again in 15 minutes.';
                // Log attempt
                $stmt = $db->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)');
                $stmt->execute([$username, $ip, 0]);
            } else {
                $stmt = $db->prepare('
                    SELECT id, username, email, password, full_name, role, is_active, login_attempts 
                    FROM users 
                    WHERE (username = ? OR email = ?) 
                    AND role IN ("guest", "user") 
                    AND is_active = TRUE
                ');
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();

                if (!$user) {
                    $errors[] = 'Invalid username or password.';
                    $stmt = $db->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)');
                    $stmt->execute([$username, $ip, 0]);
                } elseif ($user['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                    $errors[] = 'Account locked due to too many failed attempts.';
                } elseif (!password_verify($password, $user['password'])) {
                    $errors[] = 'Invalid username or password.';
                    $stmt = $db->prepare('UPDATE users SET login_attempts = login_attempts + 1, last_attempt = NOW() WHERE id = ?');
                    $stmt->execute([$user['id']]);
                    $stmt = $db->prepare('INSERT INTO login_attempts (username, ip_address, success, user_id) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$username, $ip, 0, $user['id']]);
                } else {
                    // Login Sukses
                    $stmt = $db->prepare('UPDATE users SET login_attempts = 0, last_login = NOW() WHERE id = ?');
                    $stmt->execute([$user['id']]);

                    $stmt = $db->prepare('INSERT INTO login_attempts (username, ip_address, success, user_id) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$username, $ip, 1, $user['id']]);

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'] ?: $user['username'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    $_SESSION['login_type'] = 'user';

                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60);
                        setcookie('remember_token', $token, $expiry, '/', '', true, true);
                        $stmt = $db->prepare('INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)');
                        $stmt->execute([$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', $expiry)]);
                    }

                    logActivity('user_login', "User login successful: {$user['username']}");

                    $redirect = $_SESSION['redirect_url'] ?? 'index.php';
                    unset($_SESSION['redirect_url']);

                    // REDIRECT (Aman dilakukan di sini karena belum ada output HTML)
                    header('Location: ' . $redirect);
                    exit;
                }
            }
        }
    }
}

// 4. BARU INCLUDE HEADER DI SINI
// Karena semua logika redirect sudah selesai, aman untuk menampilkan HTML sekarang.
require_once 'partials/header.php';
?>

<style>
    /* RESET BODY AGAR HEADER TIDAK RUSAK */
    body {
        display: block !important;
        min-height: 100vh;
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
    }

    body.dark-mode {
        background: linear-gradient(135deg, #0a0a0a 0%, #171717 100%);
    }

    /* CONTAINER UTAMA */
    .login-page-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 80px);
        /* Kurangi tinggi header */
        padding: 2rem 1rem;
        position: relative;
    }

    /* DEKORASI LATAR BELAKANG */
    .login-bg-decor {
        position: absolute;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: 0;
        pointer-events: none;
    }

    .login-bg-decor::before {
        content: '';
        position: absolute;
        top: -10%;
        right: -5%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.1) 0%, transparent 70%);
        border-radius: 50%;
    }

    .login-bg-decor::after {
        content: '';
        position: absolute;
        bottom: -10%;
        left: -5%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.05) 0%, transparent 70%);
        border-radius: 50%;
    }

    /* LOGIN CARD */
    .login-card {
        background: #ffffff;
        width: 100%;
        max-width: 420px;
        border-radius: 20px;
        padding: 2.5rem;
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e5e5;
        position: relative;
        z-index: 1;
        animation: slideUpFade 0.6s ease-out;
    }

    .login-page-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        width: 100%;
        padding: 1.5rem;
        position: relative;
    }

    .login-bg-decor {
        position: absolute;
        inset: 0;
        z-index: 0;
    }


    body.dark-mode .login-card {
        background: #171717;
        border-color: #333;
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.5);
    }

    /* HEADER & ICON */
    .card-header-visual {
        text-align: center;
        margin-bottom: 2rem;
    }

    .brand-icon {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, #dc2626, #991b1b);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 1rem;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);

        /* TRIGGER SETTING */
        cursor: pointer;
        user-select: none;
        transition: transform 0.1s ease;
    }

    .brand-icon:active {
        transform: scale(0.9);
    }

    .brand-icon.shake {
        animation: shake 0.3s ease-in-out;
    }

    @keyframes shake {
        0% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-5px);
        }

        75% {
            transform: translateX(5px);
        }

        100% {
            transform: translateX(0);
        }
    }

    .login-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
        background: linear-gradient(to right, #dc2626, #b91c1c);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    body.dark-mode .login-title {
        background: linear-gradient(to right, #f87171, #ef4444);
        -webkit-background-clip: text;
    }

    .login-subtitle {
        color: #525252;
        font-size: 0.95rem;
        margin-top: 0.5rem;
    }

    body.dark-mode .login-subtitle {
        color: #d4d4d4;
    }

    /* FORM */
    .form-group {
        margin-bottom: 1.5rem;
        text-align: left;
    }

    .form-label {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        color: #171717;
    }

    body.dark-mode .form-label {
        color: #e5e5e5;
    }

    .input-wrapper {
        position: relative;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px 12px 45px;
        border-radius: 12px;
        border: 1px solid #d4d4d4;
        background: #f5f5f5;
        color: #171717;
        font-size: 1rem;
        transition: 0.2s;
    }

    body.dark-mode .form-control {
        background: #262626;
        border-color: #404040;
        color: white;
    }

    .form-control:focus {
        outline: none;
        border-color: #dc2626;
        background: #ffffff;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
    }

    body.dark-mode .form-control:focus {
        background: #0a0a0a;
    }

    .input-icon {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #525252;
        font-size: 1.1rem;
        pointer-events: none;
    }

    body.dark-mode .input-icon {
        color: #a3a3a3;
    }

    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #525252;
        cursor: pointer;
    }

    body.dark-mode .password-toggle {
        color: #a3a3a3;
    }

    /* BUTTONS */
    .btn-login {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        color: white;
        border: none;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(220, 38, 38, 0.4);
    }

    /* LINKS */
    .form-options {
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
        margin-bottom: 1.5rem;
        color: #525252;
    }

    body.dark-mode .form-options {
        color: #a3a3a3;
    }

    .form-link {
        color: #dc2626;
        text-decoration: none;
        font-weight: 600;
    }

    .form-link:hover {
        text-decoration: underline;
    }

    body.dark-mode .form-link {
        color: #f87171;
    }

    .card-footer-text {
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e5e5e5;
        text-align: center;
        font-size: 0.9rem;
        color: #525252;
    }

    body.dark-mode .card-footer-text {
        border-color: #333;
        color: #a3a3a3;
    }

    /* ALERTS & ANIMATION */
    .alert {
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

    .alert-success {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    body.dark-mode .alert-error {
        background: rgba(153, 27, 27, 0.2);
        border-color: #7f1d1d;
        color: #fca5a5;
    }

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

    @media (max-width: 480px) {
        .login-card {
            padding: 1.5rem;
        }
    }
</style>

<div class="login-page-wrapper">
    <div class="login-bg-decor"></div>

    <div class="login-card">
        <div class="card-header-visual">
            <div class="brand-icon" id="secretTrigger" title="User Login">
                <i class="fas fa-user-circle"></i>
            </div>
            <h1 class="login-title">Masuk Pengguna</h1>
            <p class="login-subtitle">Selamat datang kembali! Silakan masukkan data kamu.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" id="loginForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

            <div class="form-group">
                <label for="username" class="form-label">Nama Pengguna atau Email</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" placeholder="example@gmail.com" required autofocus>
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan Kata Sandi" required>
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-options">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="remember" style="accent-color: #dc2626;"> Ingat Saya
                </label>
                <a href="forgot_password.php" class="form-link">Lupa Kata Sandi?</a>
            </div>

            <button type="submit" class="btn-login" id="submitBtn">
                Masuk <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div class="card-footer-text">
            Belum punya akun? <a href="register.php" class="form-link">Buat Akun</a>
            <br>
            <a href="index.php" style="font-size:0.85rem; margin-top:10px; display:inline-block; color:#6b7280; text-decoration:none;">
                &larr; Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Secret 10-Click Trigger Logic
        const trigger = document.getElementById('secretTrigger');
        let clickCount = 0;
        let clickTimer;

        if (trigger) {
            trigger.addEventListener('click', function() {
                clickCount++;

                // Visual Feedback (Shake effect)
                trigger.classList.add('shake');
                setTimeout(() => trigger.classList.remove('shake'), 300);

                // Reset hitungan jika tidak diklik lagi dalam 2 detik
                clearTimeout(clickTimer);
                clickTimer = setTimeout(() => {
                    clickCount = 0;
                }, 2000);

                // Jika mencapai 10 klik
                if (clickCount >= 10) {
                    // Efek sukses sebelum pindah
                    trigger.style.background = '#22c55e'; // Hijau
                    trigger.innerHTML = '<i class="fas fa-check"></i>';

                    setTimeout(() => {
                        window.location.href = 'login_admin.php';
                    }, 500);
                }
            });
        }

        // 2. Toggle Password
        const toggleBtn = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');
        if (toggleBtn && passInput) {
            toggleBtn.addEventListener('click', function() {
                const type = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passInput.setAttribute('type', type);
                this.querySelector('i').className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
            });
        }

        // 3. Loading State
        const form = document.getElementById('loginForm');
        const btn = document.getElementById('submitBtn');
        if (form) {
            form.addEventListener('submit', function() {
                if (form.checkValidity()) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    btn.style.opacity = '0.8';
                }
            });
        }
    });
</script>

<?php require_once 'partials/footer.php'; ?>