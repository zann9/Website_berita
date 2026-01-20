<footer class="modern-footer">
    <div class="footer-wave"></div>

    <div class="footer-main">
        <div class="footer-container">
            <div class="footer-brand-card">
                <div class="brand-header">
                    <div class="brand-logo">
                        <span class="logo-icon">⚡</span>
                        <h3 class="brand-name"><?php echo defined('SITE_NAME') ? SITE_NAME : 'Wakanda Blog'; ?></h3>
                    </div>
                    <p class="brand-slogan">Redefining Digital Excellence with Power & Precision</p>
                </div>

                <div class="social-showcase">
                    <p class="social-title">Follow Our Journey</p>
                    <div class="social-links">
                        <a href="https://wa.me//6283838422976" onclick="shareOnWhatsApp()" class="social-btn whatsapp" title="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="https://www.facebook.com/nurul.vauzan.7?mibextid=rS40aB7S9Ucbxw6v" onclick="shareOnFacebook()" class="social-btn facebook" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://x.com/BenciTrial99999" onclick="shareOnTwitter()" class="social-btn twitter" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="https://www.instagram.com/_itzmezann?igsh=MWJwY3Z1cDkwNHMxbg==" onclick="shareOnInstagram()" class="social-btn instagram" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="footer-nav-grid">
                <div class="nav-card">
                    <h4 class="nav-title">
                        <i class="fas fa-rocket"></i> Quick Access
                    </h4>
                    <ul class="nav-list">
                        <li><a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                        <li><a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About</a></li>
                        <li><a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="article.php" class="nav-link"><i class="fas fa-newspaper"></i> Articles</a></li>
                            <li><a href="category.php" class="nav-link"><i class="fas fa-folder"></i> Categories</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="nav-card">
                    <h4 class="nav-title">
                        <i class="fas fa-fire"></i> Hot Categories
                    </h4>
                    <ul class="nav-list">
                        <?php
                        if (function_exists('getDB')) {
                            $db = getDB();
                            $stmt = $db->query('SELECT name, slug FROM categories ORDER BY name LIMIT 5');
                            while ($category = $stmt->fetch()) {
                                echo '<li>
                                        <a href="#?slug=' . $category['slug'] . '" class="nav-link">
                                            <i class="fas fa-tag"></i>
                                            <span>' . htmlspecialchars($category['name']) . '</span>
                                        </a>
                                      </li>';
                            }
                        } else {
                            echo '<li><a href="#" class="nav-link"><i class="fas fa-tag"></i> Tech News</a></li>';
                            echo '<li><a href="#" class="nav-link"><i class="fas fa-tag"></i> Lifestyle</a></li>';
                            echo '<li><a href="#" class="nav-link"><i class="fas fa-tag"></i> Finance</a></li>';
                        }
                        ?>
                    </ul>
                </div>

                <div class="nav-card newsletter-card">
                    <h4 class="nav-title">
                        <i class="fas fa-bell"></i> Stay Connected
                    </h4>
                    <p class="newsletter-desc">Get exclusive updates, articles, and insights delivered weekly.</p>

                    <form class="newsletter-form" id="footerNewsletter">
                        <div class="newsletter-input-group">
                            <input type="email" class="newsletter-input" placeholder="you@example.com" required>
                            <button type="submit" class="newsletter-submit">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                        <div class="newsletter-message"></div>
                    </form>

                    <div class="contact-info">
                        <div class="contact-row">
                            <i class="fas fa-envelope"></i>
                            <span>support@<?php echo defined('SITE_NAME') ? strtolower(SITE_NAME) : 'wakanda'; ?>.com</span>
                        </div>
                        <div class="contact-row">
                            <i class="fas fa-phone"></i>
                            <span>+1 (555) 123-4567</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom-bar">
        <div class="footer-container">
            <div class="bottom-content">
                <p class="copyright-text">
                    © <?php echo date('Y'); ?> <strong><?php echo defined('SITE_NAME') ? SITE_NAME : 'Wakanda'; ?></strong>. All Rights Reserved.
                </p>

                <div class="bottom-right">
                    <div class="powered-badge">
                        <i class="fas fa-bolt"></i>
                        <span>Powered by Wakanda Technology</span>
                    </div>

                    <div class="legal-links">
                        <a href="#" class="legal-link">Privacy</a>
                        <a href="#" class="legal-link">Terms</a>
                        <a href="#" class="legal-link">Cookies</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="notification-container" id="notificationContainer"></div>
</footer>

<style>
    /* ========================================= */
    /* 1. VARIABEL WARNA (Konfigurasi Tema)      */
    /* ========================================= */
    :root {
        /* Warna Statis (Tidak berubah) */
        --red-primary: #e11d48;
        --red-dark: #be123c;
        --red-light: #fb7185;

        /* Variabel Dinamis (Light Mode Default) */
        --f-bg-main: #ffffff;
        --f-bg-card: #f8fafc;
        --f-text-head: #1e293b;
        --f-text-body: #475569;
        --f-border: #e2e8f0;
        --f-bottom-bg: #0f172a;
        --f-bottom-text: #ffffff;

        /* Utilitas */
        --shadow-sm: 0 4px 15px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 10px 30px rgba(0, 0, 0, 0.15);
        --shadow-lg: 0 20px 50px rgba(0, 0, 0, 0.2);
        --radius-lg: 1.5rem;
        --radius-md: 1rem;
        --radius-sm: 0.75rem;
        --transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* ========================================= */
    /* 2. DARK MODE OVERRIDES (FIXED)            */
    /* ========================================= */
    [data-bs-theme="dark"] body,
    body.dark-mode,
    body.dark-theme,
    :root[data-theme="dark"] {
        --f-bg-main: #0f172a !important;
        --f-bg-card: #1e293b !important;
        --f-text-head: #f1f5f9 !important;
        --f-text-body: #94a3b8 !important;
        --f-border: #334155 !important;
        --f-bottom-bg: #020617 !important;
        --f-bottom-text: #cbd5e1 !important;
    }

    /* ========================================= */
    /* 3. FOOTER STYLING (Menggunakan Variabel)  */
    /* ========================================= */

    .modern-footer {
        position: relative;
        background-color: var(--f-bg-main);
        color: var(--f-text-body);
        font-family: 'Inter', 'Segoe UI', sans-serif;
        overflow: hidden;
        margin-top: 6rem;
        transition: var(--transition);
        border-top: 1px solid var(--f-border);
    }

    /* Floating Theme Button Style */
    .fab-theme {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--f-bg-card);
        border: 1px solid var(--f-border);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        cursor: pointer;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: var(--f-text-head);
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .fab-theme:hover {
        transform: scale(1.1) rotate(15deg);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        color: var(--red-primary);
    }

    /* Wave Decoration */
    .footer-wave {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 120px;
        background: var(--red-primary);
        clip-path: ellipse(150% 100% at 50% 0%);
        opacity: 0.1;
    }

    body.dark-mode .footer-wave,
    [data-bs-theme="dark"] .footer-wave {
        opacity: 0.2;
    }

    .footer-main {
        padding: 5rem 0 3rem;
        position: relative;
        z-index: 2;
    }

    .footer-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 2rem;
    }

    /* Brand Card */
    .footer-brand-card {
        background: linear-gradient(135deg, var(--red-primary), var(--red-dark));
        color: white;
        padding: 2.5rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        margin-bottom: 3rem;
        position: relative;
        overflow: hidden;
    }

    .footer-brand-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15), transparent);
        animation: rotate 20s linear infinite;
    }

    @keyframes rotate {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    .brand-header {
        position: relative;
        z-index: 2;
    }

    .brand-logo {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .logo-icon {
        font-size: 3.5rem;
        filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.4));
    }

    .brand-name {
        font-size: 2.2rem;
        font-weight: 800;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .brand-slogan {
        font-size: 1.1rem;
        opacity: 0.95;
        line-height: 1.6;
        margin: 1rem 0 2rem;
    }

    .social-showcase {
        position: relative;
        z-index: 2;
    }

    .social-title {
        font-size: 1rem;
        margin-bottom: 1rem;
        opacity: 0.9;
    }

    .social-links {
        display: flex;
        gap: 1rem;
    }

    .social-btn {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        transition: var(--transition);
        border: 2px solid rgba(255, 255, 255, 0.2);
    }

    .social-btn:hover {
        transform: translateY(-8px) scale(1.1);
        background: white;
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
    }

    .social-btn.whatsapp:hover {
        color: #25D366;
    }

    .social-btn.facebook:hover {
        color: #1877F2;
    }

    .social-btn.twitter:hover {
        color: #1DA1F2;
    }

    .social-btn.instagram:hover {
        background: linear-gradient(45deg, #405DE6, #E1306C);
    }

    /* Navigation Grid */
    .footer-nav-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 2rem;
        margin-top: 2rem;
    }

    @media (max-width: 992px) {
        .footer-nav-grid {
            grid-template-columns: 1fr;
            /* Ubah jadi 1 kolom ke bawah */
            gap: 2rem;
        }
    }

    .nav-card {
        background-color: var(--f-bg-card);
        padding: 2rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        transition: var(--transition);
        border: 1px solid var(--f-border);

        /* TAMBAHAN PENTING: */
        min-width: 0;
        /* Mencegah flex/grid item overflow */
        overflow: hidden;
        /* Memastikan konten anak tidak keluar */
    }

    .nav-card:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-lg);
        border-color: var(--red-primary);
    }

    .nav-title {
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--red-primary);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .nav-title i {
        font-size: 1.5rem;
    }

    .nav-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 0.75rem 0;
        color: var(--f-text-body);
        text-decoration: none;
        border-radius: var(--radius-sm);
        transition: var(--transition);
        font-weight: 500;
    }

    .nav-link:hover {
        background: var(--red-primary);
        color: white !important;
        padding-left: 1.2rem;
        transform: translateX(8px);
    }

    .nav-link:hover i {
        color: white;
    }

    .nav-link i {
        width: 20px;
        color: var(--red-primary);
        transition: var(--transition);
    }

    /* Newsletter Card */
    .newsletter-card {
        background: linear-gradient(135deg, var(--red-dark), var(--red-primary));
        color: white;
    }

    .newsletter-card .nav-title {
        color: white;
    }

    .newsletter-desc {
        margin-bottom: 1.5rem;
        line-height: 1.6;
        opacity: 0.95;
        color: white;
    }

    /* === BAGIAN YANG DIUBAH AGAR FORM TIDAK MELEBIHI LAYAR === */
    .newsletter-form {
        width: 100%;
        display: block;
        /* Pastikan dia block, bukan flex/inline aneh */
    }

    .newsletter-input-group {
        display: flex;
        /* Flexbox untuk input + tombol */
        width: 100%;
        /* Wajib 100% */
        max-width: 100%;
        /* Jangan pernah melebihi container */
        box-sizing: border-box;
        /* Hitung padding dalam lebar */

        border-radius: var(--radius-md);
        overflow: hidden;
        /* Potong jika ada yang lewat */
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }

    .newsletter-input {
        /* PROPERTI KUNCI AGAR TIDAK OVERFLOW: */
        flex: 1 1 auto;
        /* Flex-grow, Flex-shrink (bisa mengecil), Auto basis */
        width: 100%;
        min-width: 0;
        /* SANGAT PENTING: Izinkan input mengecil di layar sempit */

        padding: 1rem 1.2rem;
        border: none;
        background: rgba(255, 255, 255, 0.95);
        color: #1e293b;
        font-size: 1rem;
    }

    /* === AKHIR PERUBAHAN === */

    .newsletter-input::placeholder {
        color: #64748b;
    }

    .newsletter-submit {
        flex: 0 0 auto;
        /* Jangan membesar atau mengecil, sesuai ukuran isi icon */
        background: white;
        color: var(--red-primary);
        border: none;
        padding: 0 1.2rem;
        /* Sedikit kurangi padding tombol jika perlu */
        cursor: pointer;
        font-size: 1.2rem;
        transition: var(--transition);
    }

    .newsletter-submit:hover {
        background: var(--red-light);
        color: white;
    }

    .contact-info {
        margin-top: 1.5rem;
        color: white;
    }

    .contact-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0.8rem;
    }

    .contact-row i {
        width: 20px;
        text-align: center;
    }

    /* Bottom Bar */
    .footer-bottom-bar {
        background-color: var(--f-bottom-bg);
        color: var(--f-bottom-text);
        padding: 2rem 0;
        margin-top: 4rem;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
    }

    .bottom-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1.5rem;
    }

    @media (max-width: 768px) {
        .bottom-content {
            flex-direction: column;
            text-align: center;
        }
    }

    .copyright-text {
        font-size: 1rem;
        font-weight: 500;
    }

    .bottom-right {
        display: flex;
        align-items: center;
        gap: 3rem;
    }

    @media (max-width: 768px) {
        .bottom-right {
            flex-direction: column;
            gap: 1.5rem;
        }
    }

    .powered-badge {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        background: var(--red-primary);
        color: white;
        padding: 0.6rem 1.2rem;
        border-radius: 2rem;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .powered-badge i {
        animation: pulse 2s infinite;
    }

    .legal-links {
        display: flex;
        gap: 2rem;
    }

    .legal-link {
        color: var(--f-bottom-text);
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition);
        opacity: 0.7;
    }

    .legal-link:hover {
        color: var(--red-primary);
        opacity: 1;
    }
</style>

<script>
    // Back to Top Button Logic
    const backToTopBtn = document.getElementById('backToTop');

    if (backToTopBtn) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                backToTopBtn.style.opacity = '1';
                backToTopBtn.style.visibility = 'visible';
            } else {
                backToTopBtn.style.opacity = '0';
                backToTopBtn.style.visibility = 'hidden';
            }
        });

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    // Social Share Functions
    function shareOnWhatsApp() {
        window.open('https://wa.me/?text=' + encodeURIComponent(document.title + ' ' + window.location.href));
    }

    function shareOnFacebook() {
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(window.location.href));
    }

    function shareOnTwitter() {
        window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(document.title) + '&url=' + encodeURIComponent(window.location.href));
    }

    function shareOnInstagram() {
        alert('Copy this link to share on Instagram: ' + window.location.href);
    }
</script>