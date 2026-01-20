<?php
// FILE: verify_otp.php
require_once 'config.php';

$pageTitle = 'Verifikasi OTP';
$message = '';
$msgType = '';
// Debug mode otomatis aktif jika ada ?debug=1
$debugMode = isset($_GET['debug']) && $_GET['debug'] == 1;

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id === 0) {
    header("Location: forgot_password.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $otp_input = $_POST['otp_code'] ?? '';
    $post_user_id = intval($_POST['user_id']);

    $stmt = $db->prepare("SELECT id, otp_code, reset_token, reset_expires FROM users WHERE id = ?");
    $stmt->execute([$post_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $currentTime = date('Y-m-d H:i:s');
        $dbOtp = trim($user['otp_code'] ?? ''); // OTP dari DB
        $inputOtp = trim($otp_input); // OTP dari Input

        // Cek Kecocokan
        if ($dbOtp === $inputOtp) {
            if ($user['reset_expires'] > $currentTime) {
                // SUKSES
                $_SESSION['otp_verified_user_id'] = $user['id'];
                header("Location: reset_password.php?token=" . $user['reset_token']);
                exit();
            } else {
                $message = "❌ Kode OTP sudah kadaluarsa.";
                $msgType = 'error';
            }
        } else {
            $message = "❌ Kode OTP salah.";
            $msgType = 'error';

            // --- DEBUG MODE: TAMPILKAN KE LAYAR KENAPA SALAH ---
            // Ini akan muncul jika kamu akses url dengan ?debug=1
            if ($debugMode) {
                $message .= "<br><br><strong>🔍 DEBUG INFO:</strong><br>";
                $message .= "Input Kamu: '<strong>" . htmlspecialchars($inputOtp) . "</strong>'<br>";
                $message .= "Di Database: '<strong>" . htmlspecialchars($dbOtp) . "</strong>'<br>";
                if (empty($dbOtp)) {
                    $message .= "⚠️ <em>Data di Database KOSONG. Artinya file forgot_password.php gagal menyimpan OTP.</em>";
                } elseif (strlen($dbOtp) < 6) {
                    $message .= "⚠️ <em>Data di Database terpotong (kurang dari 6 angka). Cek tipe data kolom DB (harus VARCHAR).</em>";
                }
            }
            // ---------------------------------------------------
        }
    } else {
        $message = "❌ User tidak valid.";
        $msgType = 'error';
    }
}

// Ambil info user untuk tampilan
$db = getDB();
$stmtInfo = $db->prepare("SELECT username, phone FROM users WHERE id = ?");
$stmtInfo->execute([$user_id]);
$userInfo = $stmtInfo->fetch(PDO::FETCH_ASSOC);

if (!$userInfo) {
    header("Location: forgot_password.php");
    exit();
}
$maskedPhone = substr($userInfo['phone'], 0, 4) . '****' . substr($userInfo['phone'], -3);

require_once 'partials/header.php';
?>

<main class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Verifikasi OTP</h1>
            <p>Masukkan kode 6 digit dari WhatsApp.</p>
            <div class="user-info-badge">
                User: <strong><?php echo htmlspecialchars($userInfo['username']); ?></strong><br>
                Nomor: <?php echo $maskedPhone; ?>
            </div>

            <?php if (!$debugMode): ?>
                <div style="margin-top:10px;">
                    <a href="verify_otp.php?user_id=<?php echo $user_id; ?>&debug=1" style="font-size:0.8rem; color:#d60000;">🔧 Cek Kenapa Salah (Debug)</a>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $msgType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form" id="otpForm" onsubmit="return showLoading()">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

            <div class="form-group">
                <input type="text" id="otp_code" name="otp_code" class="form-control otp-input"
                    placeholder="______" maxlength="6" pattern="[0-9]*" inputmode="numeric"
                    autocomplete="one-time-code" required autofocus>
            </div>

            <button type="submit" id="btnSubmit" class="btn btn-primary btn-block">Verifikasi</button>

            <button type="button" id="btnLoading" class="btn btn-primary btn-block" style="display:none; background-color:#b30000; cursor:not-allowed;" disabled>
                ⏳ Memproses...
            </button>
        </form>

        <div class="auth-footer">
            <a href="forgot_password.php" class="btn-link">Kirim Ulang OTP</a>
        </div>
    </div>
</main>

<style>
    /* CSS Sama seperti sebelumnya */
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
        font-family: 'Inter', sans-serif;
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
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }

    .auth-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .auth-header h1 {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--primary);
        margin: 0 0 0.5rem 0;
    }

    .user-info-badge {
        background: #f1f5f9;
        color: #475569;
        padding: 0.75rem;
        border-radius: 6px;
        margin-top: 1rem;
        font-size: 0.9rem;
        border: 1px solid #e2e8f0;
    }

    .otp-input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius);
        font-size: 2rem;
        letter-spacing: 0.8rem;
        text-align: center;
        font-weight: bold;
        margin-bottom: 1.5rem;
    }

    .otp-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(214, 0, 0, 0.1);
    }

    .btn {
        display: inline-block;
        width: 100%;
        padding: 0.8rem;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: var(--radius);
        cursor: pointer;
        font-weight: 600;
        font-size: 1rem;
        transition: 0.2s;
    }

    .alert {
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: var(--radius);
        font-size: 0.9rem;
        text-align: center;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .auth-footer {
        text-align: center;
        margin-top: 2rem;
        font-size: 0.9rem;
    }

    .auth-footer a {
        text-decoration: none;
        color: var(--primary);
    }
</style>

<script>
    // FUNGSI LOADING AGAR TOMBOL TIDAK DELAY
    function showLoading() {
        const btnSubmit = document.getElementById('btnSubmit');
        const btnLoading = document.getElementById('btnLoading');

        // Sembunyikan tombol submit asli
        btnSubmit.style.display = 'none';
        // Munculkan tombol loading
        btnLoading.style.display = 'block';

        return true; // Lanjut submit form
    }

    // Auto Focus Input
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('otp_code');
        input.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
</script>

<?php require_once 'partials/footer.php'; ?>