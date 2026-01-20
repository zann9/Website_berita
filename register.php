<?php
// register.php - Updated with Phone Number field for OTP
require_once 'config.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Register';
$pageDescription = 'Join Wakanda Blog community';
$errors = [];
$success = '';
$formData = [
    'username' => '',
    'email' => '',
    'phone' => '', // Tambahan Array Phone
    'full_name' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!validateCSRFToken($csrf_token)) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        // Collect form data
        $formData['username'] = trim($_POST['username'] ?? '');
        $formData['email'] = trim($_POST['email'] ?? '');
        $formData['phone'] = trim($_POST['phone'] ?? ''); // Tangkap input phone
        $formData['full_name'] = trim($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $agree_terms = isset($_POST['agree_terms']);

        // --- VALIDATION START ---

        // Username Validation
        if (empty($formData['username'])) {
            $errors[] = 'Username is required';
        } elseif (strlen($formData['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $formData['username'])) {
            $errors[] = 'Username can only contain letters, numbers, and underscores';
        } elseif (strlen($formData['username']) > 50) {
            $errors[] = 'Username must not exceed 50 characters';
        }

        // Email Validation
        if (empty($formData['email'])) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address';
        } elseif (strlen($formData['email']) > 100) {
            $errors[] = 'Email must not exceed 100 characters';
        }

        // Phone Validation (BARU)
        if (empty($formData['phone'])) {
            $errors[] = 'Phone number is required for account recovery (OTP)';
        } elseif (!preg_match('/^[0-9+]{10,15}$/', $formData['phone'])) {
            $errors[] = 'Please enter a valid phone number (10-15 digits)';
        }

        // Full Name Validation
        if (!empty($formData['full_name']) && strlen($formData['full_name']) > 100) {
            $errors[] = 'Full name must not exceed 100 characters';
        }

        // Password Validation
        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }

        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match';
        }

        if (!$agree_terms) {
            $errors[] = 'You must agree to the Terms of Service and Privacy Policy';
        }

        // --- DATABASE CHECKS ---
        if (empty($errors)) {
            $db = getDB();

            try {
                // Check username availability
                // Check email availability (Kode yang Anda kirim)
                $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
                $stmt->execute([$formData['email']]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain';
                }

                // Check Phone availability (BAGIAN BARU UNTUK OTP)
                // Logikanya sama: mencegah satu nomor HP dipakai dua akun
                $stmt = $db->prepare('SELECT id FROM users WHERE phone = ?');
                $stmt->execute([$formData['phone']]);
                if ($stmt->fetch()) {
                    $errors[] = 'Nomor HP sudah terdaftar pada akun lain';
                }

            
                // If still no errors, proceed with registration
                if (empty($errors)) {
                    $db->beginTransaction();

                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Generate verification token
                    $verification_token = bin2hex(random_bytes(32));

                    // Determine default role
                    $default_role = 'user';

                    // Insert new user (UPDATED QUERY)
                    $stmt = $db->prepare('
                        INSERT INTO users 
                        (username, email, phone, password, full_name, role, verification_token, 
                        email_verified, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ');

                    $stmt->execute([
                        $formData['username'],
                        $formData['email'],
                        $formData['phone'], // Masukkan no hp ke DB
                        $hashed_password,
                        $formData['full_name'] ?: null,
                        $default_role,
                        $verification_token,
                        0,  // email_verified
                        1   // is_active
                    ]);

                    $user_id = $db->lastInsertId();

                    // Log activity
                    try {
                        $stmt = $db->prepare('
                            INSERT INTO admin_logs 
                            (user_id, action, details, ip_address, user_agent) 
                            VALUES (?, ?, ?, ?, ?)
                        ');

                        $stmt->execute([
                            $user_id,
                            'user_registration',
                            json_encode([
                                'username' => $formData['username'],
                                'email' => $formData['email'],
                                'phone' => $formData['phone'] // Log phone juga
                            ]),
                            $_SERVER['REMOTE_ADDR'],
                            $_SERVER['HTTP_USER_AGENT'] ?? ''
                        ]);
                    } catch (Exception $e) {
                        error_log('Failed to log registration: ' . $e->getMessage());
                    }

                    $db->commit();

                    // Auto login
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['username'] = $formData['username'];
                    $_SESSION['role'] = $default_role;
                    $_SESSION['full_name'] = $formData['full_name'] ?: $formData['username'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();

                    header('Location: index.php');
                    exit;
                }
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Set default theme logic
$currentHour = date('H');
$autoDarkMode = ($currentHour >= 18 || $currentHour <= 6) ? 'dark' : 'light';

require_once 'partials/header.php';
?>

<style>
    /* CSS TETAP SAMA SEPERTI YANG ANDA KIRIM SEBELUMNYA */
    /* VARIABLES */
    :root {
        --reg-primary: #dc2626;
        --reg-hover: #b91c1c;
        --reg-accent: #fca5a5;
        --reg-bg-light: #fef2f2;
        --reg-bg-dark: #0a0a0a;
        --reg-card-light: #ffffff;
        --reg-card-dark: #171717;
        --reg-text-light: #1f2937;
        --reg-text-dark: #f3f4f6;
        --reg-text-muted: #6b7280;
        --reg-border: #e5e7eb;
        --reg-border-dark: #262626;
        --reg-radius: 16px;
        --reg-shadow: 0 10px 40px -10px rgba(220, 38, 38, 0.1);
    }

    body {
        display: block !important;
        min-height: 100vh;
        background: linear-gradient(135deg, #fff1f2 0%, #fff 100%);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--reg-text-light);
        margin: 0;
        padding: 0;
        transition: background 0.3s ease, color 0.3s ease;
    }

    body.dark-mode {
        background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
        color: var(--reg-text-dark);
    }

    .register-page-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 80px);
        padding: 3rem 1rem;
        position: relative;
    }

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
        background: rgba(220, 38, 38, 0.15);
        top: -5%;
        left: -10%;
    }

    .shape-2 {
        width: 300px;
        height: 300px;
        background: rgba(185, 28, 28, 0.1);
        bottom: -10%;
        right: -5%;
    }

    .register-card {
        background: var(--reg-card-light);
        width: 100%;
        max-width: 580px;
        border-radius: var(--reg-radius);
        box-shadow: var(--reg-shadow);
        border: 1px solid var(--reg-border);
        position: relative;
        z-index: 10;
        overflow: hidden;
        animation: slideUpFade 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    }

    body.dark-mode .register-card {
        background: var(--reg-card-dark);
        border-color: var(--reg-border-dark);
        box-shadow: 0 15px 50px -10px rgba(0, 0, 0, 0.6);
    }

    .card-header-styled {
        padding: 2.5rem 2rem 1.5rem;
        text-align: center;
    }

    .icon-wrapper {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--reg-primary), var(--reg-hover));
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 1.5rem auto 1.5rem;
        box-shadow: 0 4px 20px rgba(220, 38, 38, 0.4);
    }

    .alert-box a {
        color: var(--reg-primary);
        font-weight: 700;
    }

    body.dark-mode .alert-box a {
        color: #ffcccc;
    }

    .card-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0 0 0.5rem;
        background: linear-gradient(to right, var(--reg-primary), #991b1b);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-align: center;
        width: 100%;
        display: block;
    }

    body.dark-mode .card-title {
        background: linear-gradient(to right, #f87171, #ef4444);
        -webkit-background-clip: text;
    }

    .card-subtitle {
        color: var(--reg-text-muted);
        font-size: 0.95rem;
        text-align: center;
        width: 100%;
        display: block;
        margin: 0 auto;
    }

    body.dark-mode .card-subtitle {
        color: #9ca3af;
    }

    .card-body-styled {
        padding: 0 2.5rem 2.5rem;
    }

    .form-group-reg {
        margin-bottom: 1.25rem;
    }

    .form-label-reg {
        display: block;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        color: var(--reg-text-light);
        transition: color 0.3s;
    }

    body.dark-mode .form-label-reg {
        color: #e5e5e5;
    }

    .input-box {
        position: relative;
    }

    .form-control-reg {
        width: 100%;
        padding: 0.9rem 1rem 0.9rem 2.8rem;
        border-radius: 12px;
        border: 1px solid var(--reg-border);
        background: #ffffff;
        color: var(--reg-text-light);
        font-size: 0.95rem;
        transition: all 0.2s;
        box-sizing: border-box;
    }

    body.dark-mode .form-control-reg {
        background: #262626;
        border-color: var(--reg-border-dark);
        color: white;
    }

    .form-control-reg:focus {
        outline: none;
        border-color: var(--reg-primary);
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
        transition: color 0.3s;
    }

    .form-control-reg:focus+.input-icon-reg,
    .form-control-reg:focus~.input-icon-reg {
        color: var(--reg-primary);
    }

    .toggle-pass {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: var(--reg-text-muted);
    }

    .toggle-pass:hover {
        color: var(--reg-primary);
    }

    .checkbox-wrap {
        display: flex;
        align-items: start;
        gap: 10px;
        font-size: 0.9rem;
        color: var(--reg-text-muted);
        cursor: pointer;
    }

    body.dark-mode .checkbox-wrap {
        color: #9ca3af;
    }

    .custom-check {
        accent-color: var(--reg-primary);
        margin-top: 4px;
    }

    .text-link {
        color: var(--reg-primary);
        text-decoration: none;
        font-weight: 600;
    }

    .text-link:hover {
        text-decoration: underline;
        color: var(--reg-hover);
    }

    .btn-reg {
        width: 100%;
        padding: 1rem;
        background: linear-gradient(135deg, var(--reg-primary), var(--reg-hover));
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
        box-shadow: 0 8px 25px rgba(220, 38, 38, 0.4);
    }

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

    .login-link {
        color: var(--reg-primary);
        text-decoration: none;
        font-weight: 600;
    }

    .home-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: inherit;
        text-decoration: none;
        margin-top: 10px;
        transition: 0.2s;
    }

    .home-link:hover {
        color: var(--reg-primary);
    }

    .alert-box {
        padding: 1rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        display: flex;
        align-items: start;
        gap: 12px;
    }

    .alert-error {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    body.dark-mode .alert-error {
        background: rgba(127, 29, 29, 0.25);
        border-color: #7f1d1d;
        color: #fca5a5;
    }

    .float-theme-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--reg-card-light);
        border: 1px solid var(--reg-border);
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 100;
        transition: 0.3s;
        color: var(--reg-text-muted);
    }

    body.dark-mode .float-theme-btn {
        background: var(--reg-card-dark);
        border-color: var(--reg-border-dark);
        color: white;
    }

    .float-theme-btn:hover {
        transform: rotate(15deg) scale(1.1);
        color: var(--reg-primary);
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

    @media (max-width: 600px) {
        .register-card {
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }

        .card-body-styled {
            padding: 0 1rem 2rem;
        }

        .card-header-styled {
            padding: 2rem 1rem 1rem;
        }
    }
</style>

<div class="register-page-wrapper">
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <button class="float-theme-btn" id="themeToggleBtn" title="Ganti Mode">
        <i class="fas fa-moon"></i>
    </button>

    <div class="register-card">

        <div class="card-header-styled">
            <div class="icon-wrapper">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1 class="card-title">Daftar LensaPena.id</h1>
            <p class="card-subtitle">Buat akun anda di LensaPena.id</p>
        </div>

        <div class="card-body-styled">

            <?php if (!empty($errors)): ?>
                <div class="alert-box alert-error">
                    <i class="fas fa-exclamation-triangle mt-1"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" id="regForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group-reg">
                    <label class="form-label-reg">Full Name (Optional)</label>
                    <div class="input-box">
                        <i class="fas fa-id-card input-icon-reg"></i>
                        <input type="text" class="form-control-reg" name="full_name" value="<?php echo htmlspecialchars($formData['full_name']); ?>" placeholder="John Doe">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group-reg">
                        <label class="form-label-reg">Username</label>
                        <div class="input-box">
                            <i class="fas fa-user input-icon-reg"></i>
                            <input type="text" class="form-control-reg" name="username" value="<?php echo htmlspecialchars($formData['username']); ?>" placeholder="johndoe" required>
                        </div>
                    </div>
                    <div class="form-group-reg">
                        <label class="form-label-reg">Email Address</label>
                        <div class="input-box">
                            <i class="fas fa-envelope input-icon-reg"></i>
                            <input type="email" class="form-control-reg" name="email" value="<?php echo htmlspecialchars($formData['email']); ?>" placeholder="mail@site.com" required>
                        </div>
                    </div>
                </div>

                <div class="form-group-reg">
                    <label class="form-label-reg">Phone Number (For OTP)</label>
                    <div class="input-box">
                        <i class="fas fa-phone input-icon-reg"></i>
                        <input type="tel" class="form-control-reg" name="phone" value="<?php echo htmlspecialchars($formData['phone']); ?>" placeholder="081234567890" required>
                    </div>
                </div>

                <div class="form-group-reg">
                    <label class="form-label-reg">Password</label>
                    <div class="input-box">
                        <i class="fas fa-lock input-icon-reg"></i>
                        <input type="password" class="form-control-reg" name="password" id="password" placeholder="Min. 8 characters" required>
                        <button type="button" class="toggle-pass" id="togglePass"><i class="fas fa-eye"></i></button>
                    </div>
                </div>

                <div class="form-group-reg">
                    <label class="form-label-reg">Confirm Password</label>
                    <div class="input-box">
                        <i class="fas fa-check-circle input-icon-reg"></i>
                        <input type="password" class="form-control-reg" name="confirm_password" placeholder="Repeat password" required>
                    </div>
                </div>

                <div class="form-group-reg">
                    <label class="checkbox-wrap">
                        <input type="checkbox" name="agree_terms" class="custom-check" required>
                        <span>I agree to the <a href="terms.php" class="text-link">Terms</a> & <a href="privacy.php" class="text-link">Privacy</a></span>
                    </label>
                </div>

                <button type="submit" class="btn-reg" id="regBtn">
                    Create Account <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="card-footer-reg">
                Already a member? <a href="login_user.php" class="login-link">Sign In</a>
                <br>
                <a href="index.php" class="home-link">
                    <i class="fas fa-arrow-left"></i> Back to Homepage
                </a>
            </div>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Theme Logic
        const toggleBtn = document.getElementById('themeToggleBtn');
        const icon = toggleBtn.querySelector('i');
        const body = document.body;

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            body.classList.add('dark-mode');
            icon.className = 'fas fa-sun';
        }

        toggleBtn.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');
            icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });

        // Password Toggle
        const passBtn = document.getElementById('togglePass');
        const passInput = document.getElementById('password');
        if (passBtn && passInput) {
            passBtn.addEventListener('click', () => {
                const type = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passInput.setAttribute('type', type);
                passBtn.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        }

        // Loading State
        const form = document.getElementById('regForm');
        const btn = document.getElementById('regBtn');
        if (form) {
            form.addEventListener('submit', () => {
                if (form.checkValidity()) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    btn.style.opacity = '0.7';
                    btn.style.pointerEvents = 'none';
                }
            });
        }
    });
</script>

<?php require_once 'partials/footer.php'; ?>