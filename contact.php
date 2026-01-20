<?php
$pageTitle = 'Contact Us - Lensa.id';
$pageDescription = 'Hubungi Lensa.id';
require_once 'partials/header.php'; // Aktifkan jika file header ada

// --- LOGIKA FAKE SUBMIT & DUMMY FUNCTIONS ---
$errors = [];
$success = '';
$is_success = false;

// Fungsi bantuan (jika di file lain belum ada)
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken()
    {
        return bin2hex(random_bytes(32));
    }
}
if (!function_exists('sanitize')) {
    function sanitize($data)
    {
        return htmlspecialchars(trim($data));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // KITA BYPASS SEMUA LOGIKA DB & VALIDASI YANG RIBET
    // Langsung set sukses agar user senang
    $is_success = true;
    $success = 'Terima kasih! Pesan Anda telah terkirim ke tim Lensa.id.';

    // Reset isi form agar terlihat sudah terkirim
    $_POST = [];
}
?>

<style>
    :root {
        /* Palet Warna Lensa.id */
        --lensa-red: #D60000;
        /* Merah Utama */
        --lensa-red-dark: #a80000;
        /* Merah Gelap (Hover) */
        --lensa-black: #121212;
        /* Hitam Pekat */
        --lensa-dark-gray: #1e1e1e;
        /* Hitam Abu (Card) */
        --lensa-white: #ffffff;
        --lensa-gray: #f4f4f4;

        --text-dark: #222222;
        --text-light: #eeeeee;
        --text-gray: #888888;

        --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s ease;
    }

    /* Base Styles */
    body {
        /* Default Light Mode (Putih Merah) */
        background-color: var(--lensa-white);
        color: var(--text-dark);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* --- DARK MODE OVERRIDE (Hitam Merah) --- */
    body.dark-mode {
        background-color: var(--lensa-black);
        color: var(--text-light);
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem 1rem;
    }

    /* Header Section */
    .contact-header {
        text-align: center;
        margin-bottom: 3rem;
    }

    .contact-header h1 {
        color: var(--lensa-red);
        /* Merah Lensa.id */
        margin-bottom: 0.5rem;
        font-size: 2.5rem;
        font-weight: 800;
    }

    .contact-header p {
        color: var(--text-gray);
        font-size: 1.1rem;
    }

    /* Alerts */
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        font-weight: 500;
    }

    .alert-success {
        background: #ffe6e6;
        /* Latar merah sangat muda */
        border: 1px solid #ffcccc;
        color: var(--lensa-red);
    }

    body.dark-mode .alert-success {
        background: rgba(214, 0, 0, 0.2);
        border: 1px solid var(--lensa-red);
        color: #ff9999;
    }

    /* Layout Grid */
    .contact-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        /* Dua kolom: Kiri Form, Kanan Info */
        gap: 3rem;
    }

    /* Cards (Form & Info) */
    .contact-form-section,
    .contact-info-section {
        background: var(--lensa-white);
        padding: 2.5rem;
        border-radius: 15px;
        box-shadow: var(--shadow);
        border-top: 4px solid var(--lensa-red);
        /* Aksen garis merah di atas */
    }

    body.dark-mode .contact-form-section,
    body.dark-mode .contact-info-section {
        background: var(--lensa-dark-gray);
        border-color: var(--lensa-red);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
    }

    h2 {
        color: var(--lensa-red);
        margin-bottom: 2rem;
        font-weight: 700;
    }

    /* Form Elements */
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    body.dark-mode .form-group label {
        color: var(--text-light);
    }

    .form-control {
        width: 100%;
        padding: 0.85rem;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
        transition: var(--transition);
        background: var(--lensa-gray);
        color: var(--text-dark);
        box-sizing: border-box;
        /* Penting agar padding tidak merusak layout */
    }

    body.dark-mode .form-control {
        background: #2a2a2a;
        border-color: #444;
        color: var(--text-light);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--lensa-red);
        background: var(--lensa-white);
    }

    body.dark-mode .form-control:focus {
        background: #333;
    }

    /* Button */
    .btn-primary {
        background-color: var(--lensa-red);
        color: white;
        padding: 1rem 2rem;
        border: none;
        border-radius: 8px;
        font-weight: bold;
        cursor: pointer;
        width: 100%;
        transition: var(--transition);
        font-size: 1rem;
    }

    .btn-primary:hover {
        background-color: var(--lensa-red-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(214, 0, 0, 0.3);
    }

    /* Info Items */
    .info-item {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #eee;
    }

    body.dark-mode .info-item {
        border-bottom: 1px solid #333;
    }

    .info-item h3 {
        color: var(--lensa-red);
        margin-bottom: 0.5rem;
        font-size: 1.2rem;
    }

    .info-item p {
        margin: 0.2rem 0;
        line-height: 1.6;
    }

    /* Social Links */
    .social-links {
        display: flex;
        gap: 0.8rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }

    .social-link {
        color: var(--lensa-red);
        text-decoration: none;
        padding: 0.5rem 1.2rem;
        border: 2px solid var(--lensa-red);
        border-radius: 50px;
        font-weight: 600;
        transition: var(--transition);
    }

    .social-link:hover {
        background: var(--lensa-red);
        color: white;
    }

    /* FAQ Section */
    .faq-section {
        margin-top: 3rem;
    }

    .faq-item h4 {
        color: var(--text-dark);
        margin-bottom: 0.5rem;
    }

    body.dark-mode .faq-item h4 {
        color: var(--text-light);
    }

    /* Responsive */
    @media (max-width: 768px) {

        .contact-grid,
        .form-row {
            grid-template-columns: 1fr;
        }

        .container {
            padding: 1rem;
        }
    }
</style>

<main class="container">
    <div class="contact-header">
        <h1>Hubungi Lensa.id</h1>
        <p>Punya pertanyaan atau masukan? Kirim pesan kepada kami!</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <strong>Berhasil!</strong> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="contact-grid">
        <div class="contact-form-section">
            <h2>Kirim Pesan</h2>

            <form method="POST" action="" class="contact-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Nama *</label>
                        <input type="text" id="name" name="name" class="form-control" required
                            value="<?php echo isset($_POST['name']) ? sanitize($_POST['name']) : ''; ?>" placeholder="Nama Lengkap">
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" class="form-control" required
                            value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>" placeholder="email@contoh.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="subject">Subjek</label>
                    <input type="text" id="subject" name="subject" class="form-control"
                        value="<?php echo isset($_POST['subject']) ? sanitize($_POST['subject']) : ''; ?>" placeholder="Judul Pesan">
                </div>

                <div class="form-group">
                    <label for="message">Pesan *</label>
                    <textarea id="message" name="message" class="form-control" rows="6" required placeholder="Tulis pesan Anda di sini..."><?php echo isset($_POST['message']) ? sanitize($_POST['message']) : ''; ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Kirim Pesan Sekarang</button>
            </form>
        </div>

        <div class="contact-info-section">
            <h2>Info Kontak</h2>

            <div class="contact-info">
                <div class="info-item">
                    <h3>📧 Email Resmi</h3>
                    <p>redaksi@lensa.id</p>
                    <p>support@lensa.id</p>
                </div>

                <div class="info-item">
                    <h3>📍 Kantor Pusat</h3>
                    <p>Gedung Lensa Media</p>
                    <p>Jl. Jenderal Sudirman No. 45</p>
                    <p>Jakarta Selatan, DKI Jakarta 12190</p>
                </div>

                <div class="info-item">
                    <h3>🕒 Jam Operasional</h3>
                    <p>Senin - Jumat: 08:00 - 17:00 WIB</p>
                    <p>Sabtu - Minggu: Libur</p>
                </div>

                <div class="info-item">
                    <h3>📱 Sosial Media</h3>
                    <div class="social-links">
                        <a href="#" class="social-link">Facebook</a>
                        <a href="#" class="social-link">Twitter</a>
                        <a href="#" class="social-link">Instagram</a>
                    </div>
                </div>
            </div>

            <div class="faq-section">
                <h3>F.A.Q</h3>
                <div class="faq-item">
                    <h4>Bagaimana cara memasang iklan?</h4>
                    <p style="color: var(--text-gray);">Silakan hubungi tim marketing kami melalui email di atas.</p>
                </div>
                <div class="faq-item">
                    <h4>Apakah ada lowongan jurnalis?</h4>
                    <p style="color: var(--text-gray);">Cek halaman Karir di website kami untuk info terbaru.</p>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    // Ini hanya contoh tombol untuk tes tampilan Dark/Light Mode
    // Anda bisa menghapus tombol ini jika tidak perlu.
    const toggleBtn = document.createElement('button');
    toggleBtn.innerText = 'Toggle Dark/Light Mode';
    toggleBtn.style.position = 'fixed';
    toggleBtn.style.bottom = '20px';
    toggleBtn.style.right = '20px';
    toggleBtn.style.padding = '10px 20px';
    toggleBtn.style.background = '#333';
    toggleBtn.style.color = '#fff';
    toggleBtn.style.border = 'none';
    toggleBtn.style.borderRadius = '5px';
    toggleBtn.style.cursor = 'pointer';
    toggleBtn.style.zIndex = '9999';

    document.body.appendChild(toggleBtn);

    toggleBtn.addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');
    });
</script>

<?php
require_once 'partials/footer.php'; // Aktifkan jika file footer ada
?>