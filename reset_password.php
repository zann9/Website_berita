<?php
// FILE: reset_password.php
require_once 'config.php';

$pageTitle = 'Reset Password';
$errors = [];
$success = '';
$showForm = false;
$user = null;

// Debug Mode
$debugMode = isset($_GET['debug']) && $_GET['debug'] == 1;
$debugMsg = '';

// Ambil Token
$token = $_GET['token'] ?? $_POST['token'] ?? '';

if (empty($token)) {
    $errors[] = 'Token tidak ditemukan di URL.';
} else {
    $db = getDB();

    // --- PERBAIKAN ZONA WAKTU ---
    // Kita gunakan waktu PHP sebagai patokan, jangan pakai NOW() database
    $currentTime = date('Y-m-d H:i:s');

    // DEBUG: Cek Token
    if ($debugMode) {
        $checkStmt = $db->prepare('SELECT id, username, reset_expires FROM users WHERE reset_token = ?');
        $checkStmt->execute([$token]);
        $checkUser = $checkStmt->fetch(PDO::FETCH_ASSOC);

        $debugMsg .= "<div style='background:#333; color:#fff; padding:10px; margin-bottom:10px; border-radius:5px; font-family:monospace;'>";
        $debugMsg .= "<strong>🔍 DEBUG TOKEN (Timezone Fix):</strong><br>";

        if ($checkUser) {
            $debugMsg .= "✅ User DB: " . $checkUser['username'] . "<br>";
            $debugMsg .= "Expired DB: " . $checkUser['reset_expires'] . "<br>";
            $debugMsg .= "Waktu PHP: " . $currentTime . "<br>";

            if ($checkUser['reset_expires'] > $currentTime) {
                $debugMsg .= "<span style='color:#4ade80'>✅ Status PHP: VALID (Masih berlaku)</span><br>";
            } else {
                $debugMsg .= "<span style='color:#f87171'>❌ Status PHP: KADALUARSA</span><br>";
            }
        } else {
            $debugMsg .= "❌ Token SALAH (Tidak ada di DB).<br>";
        }
        $debugMsg .= "</div>";
    }

    // --- QUERY UTAMA YANG DIPERBAIKI ---
    // Ganti 'NOW()' dengan '?' dan masukkan $currentTime
    // Ini memaksa Database membandingkan dengan jam PHP, bukan jam MySQL
    $stmt = $db->prepare('SELECT id, username FROM users WHERE reset_token = ? AND reset_expires > ?');
    $stmt->execute([$token, $currentTime]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $errors[] = 'Link reset password tidak valid atau sudah kadaluarsa.';
        if (!$debugMode) {
            $errors[] = '<a href="reset_password.php?token=' . $token . '&debug=1">Klik untuk Cek Debug</a>';
        }
    } else {
        $showForm = true;

        // PROSES UBAH PASSWORD
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (strlen($password) < 6) {
                $errors[] = 'Password minimal 6 karakter.';
            } elseif ($password !== $confirm_password) {
                $errors[] = 'Konfirmasi password tidak cocok.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                try {
                    // Update Password & Bersihkan Token
                    $stmtUpdate = $db->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL, otp_code = NULL WHERE id = ?');

                    if ($stmtUpdate->execute([$hashed_password, $user['id']])) {
                        $success = 'Password berhasil diubah!';
                        $showForm = false;
                        // Redirect otomatis
                        header("refresh:3;url=login.php");
                    } else {
                        $errors[] = 'Gagal update database.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Error: ' . $e->getMessage();
                }
            }
        }
    }
}

require_once 'partials/header.php';
?>

<main class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Reset Password</h1>
            <?php if ($showForm): ?>
                <p>Halo <strong><?php echo htmlspecialchars($user['username']); ?></strong></p>
                <p style="font-size:0.9rem; color:#666;">Silakan buat password baru.</p>
            <?php endif; ?>
        </div>

        <?php echo $debugMsg; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin:0; padding-left:1rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <h3>✅ Berhasil!</h3>
                <p><?php echo $success; ?></p>
                <p>Mengalihkan ke halaman login...</p>
                <a href="login.php" class="btn btn-primary btn-block">Login Sekarang</a>
            </div>
        <?php endif; ?>

        <?php if ($showForm): ?>
            <form method="POST" action="" class="auth-form">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter" autofocus>
                </div>
                <div class="form-group">
                    <label>Ulangi Password</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6" placeholder="Ketik ulang password">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Simpan Password</button>
            </form>
        <?php endif; ?>

        <?php if (!$showForm && !$success): ?>
            <div class="auth-footer"><a href="forgot_password.php">Minta Link Baru</a></div>
        <?php endif; ?>
    </div>
</main>
<style>
    /* CSS Sama */
    :root {
        --primary: #d60000;
        --primary-hover: #b30000;
        --bg-body: #f3f4f6;
        --bg-card: #ffffff;
        --text-main: #1f2937;
        --text-muted: #6b7280;
        --border-color: #e5e7eb;
        --radius: 8px;
    }

    body {
        background: var(--bg-body);
        color: var(--text-main);
        font-family: sans-serif;
    }

    .auth-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    .auth-card {
        background: var(--bg-card);
        width: 100%;
        max-width: 450px;
        padding: 2.5rem;
        border-radius: var(--radius);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .auth-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .auth-header h1 {
        color: var(--primary);
        margin: 0 0 0.5rem 0;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius);
        box-sizing: border-box;
    }

    .btn {
        display: block;
        width: 100%;
        padding: 0.75rem;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: var(--radius);
        cursor: pointer;
        font-weight: bold;
    }

    .alert {
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: var(--radius);
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
        text-align: center;
    }
</style>
<?php require_once 'partials/footer.php'; ?>