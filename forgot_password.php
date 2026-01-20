<?php
// FILE: forgot_password.php
require_once 'config.php';

$pageTitle = 'Lupa Password';
$message = '';
$msgType = '';
$debugOutput = '';
$debugMode = isset($_GET['debug']) && $_GET['debug'] == 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    // Debug 1: Cek Input
    if ($debugMode) {
        $debugOutput .= '<div class="card debug-section"><h2>🔍 Debug Process</h2>';
        $debugOutput .= '<div class="step"><strong>STEP 1: Input</strong><br>Phone: ' . htmlspecialchars($_POST['phone'] ?? '') . '</div>';
    }

    // 1. Bersihkan Input
    $rawPhone = $_POST['phone'] ?? '';
    $phone = preg_replace('/[^0-9]/', '', $rawPhone);

    // 2. Format Database (08...)
    if (substr($phone, 0, 2) == '62') {
        $phoneDb = '0' . substr($phone, 2);
    } else {
        $phoneDb = $phone;
    }

    // Cek User
    try {
        $stmt = $db->prepare("SELECT id, username, phone FROM users WHERE phone = ?");
        $stmt->execute([$phoneDb]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $message = "Error DB: " . $e->getMessage();
        $msgType = 'error';
    }

    if ($user) {
        // 3. Generate OTP & TOKEN (INI YANG SEBELUMNYA KURANG)
        $otpCode = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = bin2hex(random_bytes(32)); // <-- Generate Token Reset
        $expiry = time() + 600; // 10 menit

        // --- SIMPAN KEDUANYA KE DATABASE ---
        try {
            // Update: otp_code, reset_token, dan reset_expires
            $updateStmt = $db->prepare("UPDATE users SET otp_code = ?, reset_token = ?, reset_expires = ? WHERE id = ?");
            $updateStmt->execute([$otpCode, $token, date('Y-m-d H:i:s', $expiry), $user['id']]);

            if ($debugMode) $debugOutput .= '<div class="step"><strong>STEP 2: Save DB</strong><br>✅ OTP & Token Disimpan.<br>Token: ' . $token . '</div>';
        } catch (PDOException $e) {
            $message = "Gagal Update DB: " . $e->getMessage();
            $msgType = 'error';
        }

        // 4. Format WA (62...)
        $phoneWa = $user['phone'];
        if (substr($phoneWa, 0, 1) == '0') {
            $phoneWa = '62' . substr($phoneWa, 1);
        }

        // 5. Kirim Fonnte (Hanya kirim OTP, Token disimpan diam-diam)
        $apiKey = 'GNtDjg9FPuY5zKwXxJ4g'; // TOKEN KAMU
        $waMessage = "*KODE OTP RESET PASSWORD*\n\nKode: *$otpCode*\n\nJangan berikan ke siapapun.";

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.fonnte.com/send',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => array(
                'target' => $phoneWa,
                'message' => $waMessage,
                'countryCode' => '62',
            ),
            CURLOPT_HTTPHEADER => array('Authorization: ' . $apiKey),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        // Asumsi sukses kirim (agar cepat)
        header("Location: verify_otp.php?user_id=" . $user['id']);
        exit();
    } else {
        $message = "Nomor tidak terdaftar.";
        $msgType = 'error';
    }
    if ($debugMode) $debugOutput .= '</div>';
}

require_once 'partials/header.php';
?>

<main class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Lupa Password?</h1>
            <p>Masukkan nomor WhatsApp Anda.</p>
        </div>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $msgType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($debugMode) echo $debugOutput; ?>
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <input type="text" name="phone" class="form-control" placeholder="Nomor WhatsApp (08...)" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Kirim OTP</button>
        </form>
        <div class="auth-footer"><a href="login_user.php">Batal</a></div>
    </div>
</main>

<style>
    /* Style tetap sama */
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
        max-width: 500px;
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

    .btn:hover {
        background: var(--primary-hover);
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

    .debug-section {
        background: #1e293b;
        color: #e2e8f0;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        font-family: monospace;
        font-size: 0.85rem;
    }
</style>

<?php require_once 'partials/footer.php'; ?>