<?php
// FILE: register_admin.php
// Halaman Registrasi Khusus Administrator

require_once 'config.php';

// 1. CEK SESSION & REDIRECT
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Register Admin';
$errors = [];
$success = '';

// 2. LOGIKA PEMROSESAN FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Token keamanan tidak valid. Silakan refresh halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $admin_code = trim($_POST['admin_code'] ?? '');

        // Validasi Input Dasar
        if (empty($username) || empty($email) || empty($password) || empty($admin_code)) {
            $errors[] = 'Semua field wajib diisi.';
        } elseif ($password !== $confirm_password) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        } else {
            $db = getDB();

            try {
                $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('allow_admin_registration', 'admin_registration_code')");
                $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

                // MODIFIKASI MANUAL (HARDCODE)
                $allow_reg = 'true';        // Paksa registrasi aktif
                $valid_code = 'RAHASIA';    // Kode admin jadi 'RAHASIA' KODE TOKENNNN INI

                // B. VALIDASI LOGIKA ADMIN
                if ($allow_reg !== 'true') {
                    $errors[] = 'Registrasi admin saat ini dinonaktifkan oleh sistem.';
                } elseif ($admin_code !== $valid_code) {
                    $errors[] = 'Kode Registrasi Admin salah/tidak valid.';
                } else {
                    // C. CEK DUPLIKASI USER
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);

                    if ($stmt->rowCount() > 0) {
                        $errors[] = 'Username atau Email sudah terdaftar.';
                    } else {
                        // D. INSERT ADMIN BARU
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $role = 'admin';

                        $stmt = $db->prepare("INSERT INTO users (username, email, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())");

                        if ($stmt->execute([$username, $email, $hashed_password, $role])) {
                            $success = 'Akun Admin berhasil dibuat! Silakan login.';
                            logActivity('admin_registration', "New admin registered: $username");
                            echo '<meta http-equiv="refresh" content="2;url=login_admin.php">';
                        } else {
                            $errors[] = 'Gagal mendaftarkan akun. Silakan coba lagi.';
                        }
                    }
                }
            } catch (Exception $e) {
                $errors[] = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

require_once 'partials/header.php';
?>

<style>
    /* VARIABLES */
    :root {
        --reg-primary: #dc2626;
        /* Merah Utama */
        --reg-hover: #b91c1c;
        /* Merah Gelap */

        --reg-bg-light: #fef2f2;
        /* Bg Light */
        --reg-bg-dark: #0a0a0a;
        /* Bg Dark */

        --reg-card-light: #ffffff;
        --reg-card-dark: #171717;

        --reg-text-light: #1f2937;
        --reg-text-dark: #f3f4f6;
        --reg-text-muted: #6b7280;

        --reg-border: #e5e7eb;
        --reg-border-dark: #262626;

        --reg-radius: 16px;
    }

    /* GLOBAL RESET & LAYOUT */
    body {
        display: block !important;
        min-height: 100vh;
        background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
        font-family: 'Inter', sans-serif;
    }

    body.dark-mode {
        background: linear-gradient(135deg, #0a0a0a 0%, #171717 100%);
    }

    /* WRAPPER AGAR FORM DI TENGAH */
    .register-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 80px);
        padding: 3rem 1rem;
        position: relative;
    }

    /* DECORATION */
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
    .register-card {
        background: var(--reg-card-light);
        width: 100%;
        max-width: 500px;
        padding: 2.5rem;
        border-radius: var(--reg-radius);
        box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.1);
        border: 1px solid var(--reg-border);
        position: relative;
        z-index: 10;
        animation: slideUpFade 0.6s ease-out;
    }

    body.dark-mode .register-card {
        background: var(--reg-card-dark);
        border-color: var(--reg-border-dark);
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
        background: linear-gradient(135deg, var(--reg-primary), #991b1b);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 1rem;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
    }

    .reg-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
        background: linear-gradient(to right, var(--reg-primary), #7f1d1d);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    body.dark-mode .reg-title {
        background: linear-gradient(to right, #f87171, #ef4444);
        -webkit-background-clip: text;
    }

    .reg-subtitle {
        color: var(--reg-text-muted);
        font-size: 0.95rem;
        margin-top: 0.5rem;
    }

    body.dark-mode .reg-subtitle {
        color: #9ca3af;
    }

    /* FORM STYLES */
    .form-group-reg {
        margin-bottom: 1.25rem;
        text-align: left;
    }

    .form-label-reg {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        color: var(--reg-text-light);
    }

    body.dark-mode .form-label-reg {
        color: #e5e5e5;
    }

    .input-box {
        position: relative;
    }

    .form-control-reg {
        width: 100%;
        padding: 0.8rem 1rem 0.8rem 2.8rem;
        /* Padding kiri untuk ikon */
        border-radius: 12px;
        border: 1px solid var(--reg-border);
        background: #f9fafb;
        color: var(--reg-text-light);
        font-size: 1rem;
        transition: 0.2s;
        box-sizing: border-box;
        /* PENTING AGAR TIDAK MELEBAR */
    }

    body.dark-mode .form-control-reg {
        background: #262626;
        border-color: var(--reg-border-dark);
        color: white;
    }

    .form-control-reg:focus {
        outline: none;
        border-color: var(--reg-primary);
        background: white;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.15);
    }

    body.dark-mode .form-control-reg:focus {
        background: #0a0a0a;
    }

    .input-icon-reg {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--reg-text-muted);
        font-size: 1.1rem;
        pointer-events: none;
    }

    /* BUTTONS */
    .btn-reg {
        width: 100%;
        padding: 0.9rem;
        background: linear-gradient(135deg, var(--reg-primary), #991b1b);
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

    .btn-reg:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(220, 38, 38, 0.4);
    }

    /* FOOTER */
    .card-footer-reg {
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid var(--reg-border);
        text-align: center;
        font-size: 0.9rem;
        color: var(--reg-text-muted);
    }

    body.dark-mode .card-footer-reg {
        border-color: var(--reg-border-dark);
        color: #9ca3af;
    }

    .reg-link {
        color: var(--reg-primary);
        text-decoration: none;
        font-weight: 600;
    }

    .reg-link:hover {
        text-decoration: underline;
        color: #b91c1c;
    }

    body.dark-mode .reg-link:hover {
        color: #f87171;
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

    /* ANIMATION */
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
        .register-card {
            padding: 1.5rem;
        }
    }
</style>

<div class="register-wrapper">
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="register-card">

        <div class="card-header-visual">
            <div class="brand-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1 class="reg-title">Register Admin</h1>
            <p class="reg-subtitle">Create a new administrator account</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert-box alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-box alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" id="regForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <div class="form-group-reg">
                <label class="form-label-reg">Admin Registration Code</label>
                <div class="input-box">
                    <i class="fas fa-key input-icon-reg" style="color:var(--reg-primary);"></i>
                    <input type="text" class="form-control-reg" name="admin_code" placeholder="Enter secure code" required style="border-color:var(--reg-primary);">
                </div>
            </div>

            <div class="form-group-reg">
                <label class="form-label-reg">Username</label>
                <div class="input-box">
                    <i class="fas fa-user input-icon-reg"></i>
                    <input type="text" class="form-control-reg" name="username" value="<?php echo htmlspecialchars($username ?? ''); ?>" placeholder="Choose username" required>
                </div>
            </div>

            <div class="form-group-reg">
                <label class="form-label-reg">Email Address</label>
                <div class="input-box">
                    <i class="fas fa-envelope input-icon-reg"></i>
                    <input type="email" class="form-control-reg" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" placeholder="admin@example.com" required>
                </div>
            </div>

            <div class="form-group-reg">
                <label class="form-label-reg">Password</label>
                <div class="input-box">
                    <i class="fas fa-lock input-icon-reg"></i>
                    <input type="password" class="form-control-reg" name="password" placeholder="Min. 6 characters" required>
                </div>
            </div>

            <div class="form-group-reg">
                <label class="form-label-reg">Confirm Password</label>
                <div class="input-box">
                    <i class="fas fa-check-circle input-icon-reg"></i>
                    <input type="password" class="form-control-reg" name="confirm_password" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn-reg" id="regBtn">
                Create Admin Account <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div class="card-footer-reg">
            Already have an account? <a href="login_admin.php" class="reg-link">Login Admin</a>
            <br>
            <a href="index.php" style="font-size:0.85rem; margin-top:10px; display:inline-block; color:inherit; text-decoration:none; opacity:0.8;">
                &larr; Back to Home
            </a>
        </div>

    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('regForm');
        const btn = document.getElementById('regBtn');

        if (form) {
            form.addEventListener('submit', () => {
                if (form.checkValidity()) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    btn.style.opacity = '0.8';
                    btn.style.pointerEvents = 'none';
                }
            });
        }
    });
</script>

<?php require_once 'partials/footer.php'; ?>