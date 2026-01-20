<?php
$pageTitle = 'About Us';
$pageDescription = 'Learn about Wakanda Graph - Experience the future of blogging';
require_once 'partials/header.php';
// --------------------------------------------------------------------------
// PHP AREA: DILARANG MENGUBAH BAGIAN INI (Sesuai Instruksi)
// --------------------------------------------------------------------------
?>

<main class="container main-wrapper">

    <section class="about-hero animate-fade-in">
        <div class="hero-content">
            <h1 class="hero-title">About <span class="text-highlight">LensaPena.id</span></h1>
            <p class="hero-subtitle">Nikmati pengalaman nge-blog yang lebih modern dan mudah lewat platform terbaru dari LensaPena.id.</p>
            <div class="hero-line"></div>
        </div>
    </section>

    <div class="content-wrapper">

        <section class="modern-card animate-slide-up delay-1">
            <div class="card-header-styled">
                <i class="fas fa-bullseye card-icon"></i>
                <h2>Tujuan LensaPena.id</h2>
            </div>
            <div class="card-body-styled">
                <p class="text-justify">
                    Di LensaPena.id berbagi pengetahuan dan tumbuh bersama komunitas adalah hal yang penting.
                    LensaPena.id menggabungkan teknologi canggih dengan desain yang nyaman dilihat, supaya kamu bisa menikmati pengalaman blogging yang benar-benar menyenangkan.
                    LensaPena.id ingin terus berinovasi dan menghadirkan cara baru yang lebih keren untuk membuat dan membagikan konten digital.
                </p>
            </div>
        </section>

        <section class="features-section animate-slide-up delay-2">
            <div class="section-heading">
                <h2>Fitur LensaPena.id</h2>
                <div class="heading-line"></div>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-bolt"></i></div>
                    <h3>Desain Futuristis Futuristic</h3>
                    <p>Tampilan bertema futuristik ala Wakanda memberikan pengalaman yang lebih imersif dan berbeda dari platform blogging pada umumnya.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-shield-alt"></i></div>
                    <h3>Keamanan Tingkat Tinggi</h3>
                    <p>Dibangun dengan pendekatan security-first seperti perlindungan CSRF, prepared statements, dan session regeneration untuk menjaga data tetap aman..</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-mobile-alt"></i></div>
                    <h3>Responsif di Semua Perangkat</h3>
                    <p>Tampilan otomatis menyesuaikan, sehingga kontenmu tetap terlihat rapi dan nyaman baik di desktop, tablet, maupun ponsel.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-adjust"></i></div>
                    <h3>Mode Gelap</h3>
                    <p>Beralih antara tema terang dan gelap kapan saja. Preferensimu disimpan otomatis lewat localStorage agar mata lebih nyaman dan baterai lebih hemat.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-search"></i></div>
                    <h3>Pencarian Cepat</h3>
                    <p>Fitur pencarian instan berbasis AJAX tanpa library tambahan, membuat hasil muncul seketika dengan performa super ringan.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><i class="fas fa-bell"></i></div>
                    <h3>Notifikasi Real-Time</h3>
                    <p>Tetap terhubung dengan pembaca lewat notifikasi langsung dari OneSignal, sehingga pengguna tidak ketinggalan konten terbaru.</p>
                </div>
            </div>
        </section>

        <section class="modern-card animate-slide-up delay-3">
            <div class="card-header-styled">
                <i class="fas fa-code card-icon"></i>
                <h2>LensaPena.id menggunakank</h2>
            </div>
            <div class="card-body-styled">
                <p class="text-center mb-4">
                    LensaPena.id dibangun menggunakan PHP murni dan MySQL, tanpa framework, untuk memastikan performa maksimal dan kendali penuh atas sistem.
                </p>

                <div class="tech-stack-container">
                    <div class="tech-pill">
                        <i class="fab fa-php"></i> <strong>Backend:</strong> Pure PHP 8+
                    </div>
                    <div class="tech-pill">
                        <i class="fas fa-database"></i> <strong>Database:</strong> MySQL
                    </div>
                    <div class="tech-pill">
                        <i class="fab fa-css3-alt"></i> <strong>Frontend:</strong> Custom CSS
                    </div>
                    <div class="tech-pill">
                        <i class="fas fa-lock"></i> <strong>Security:</strong> CSRF Tokens
                    </div>
                    <div class="tech-pill">
                        <i class="fas fa-tachometer-alt"></i> <strong>Perf:</strong> AJAX
                    </div>
                </div>
            </div>
        </section>

        <section class="vision-section animate-slide-up delay-4">
            <div class="vision-content">
                <h2>LensaPena.id</h2>
                <p>Melambangkan puncak inovasi dan kemajuan dalam dunia konten digital.</p>

                <div class="quote-card">
                    <i class="fas fa-quote-left quote-icon"></i>
                    <blockquote>
                        "Di dunia di mana teknologi sering terasa dingin dan jauh dari manusia, LensaPena.id menghadirkan kehangatan, inovasi, dan rasa kebersamaan dalam harmoni yang sempurna."
                    </blockquote>
                </div>
            </div>
        </section>

        <section class="creator-section animate-slide-up delay-5">
            <div class="section-heading">
                <h2>Meet the Creator</h2>
                <div class="heading-line"></div>
                <p class="section-desc">Sosok di balik layar LensaPena.id yang berdedikasi membangun platform ini.</p>
            </div>

            <div class="creator-card modern-card">
                <div class="creator-grid">
                    <div class="creator-image-col">
                        <div class="creator-img-wrapper">
                            <img src="uploads/avatars/MEITU_20250829_212222820 - Salin.jpg" alt="Creator Photo" class="creator-img">
                            <div class="creator-badge"><i class="fas fa-check-circle"></i> Mahasiswa Information System 2024</div>
                        </div>
                    </div>
                    <div class="creator-info-col">
                        <h3 class="creator-name">Nurul Fauzan</h3>
                        <p class="creator-role">Lead Developer & Designer</p>

                        <p class="creator-bio">
                            Seorang pengembang web yang memiliki passion tinggi dalam menciptakan aplikasi web yang efisien, aman, dan user-friendly. Membangun LensaPena.id dari nol menggunakan Native PHP untuk membuktikan bahwa kode murni tetap powerful di era framework modern, dengan dibantu Artificial Intelligence(AI) Gemini dan DeepSeek.
                        </p>

                        <div class="creator-skills">
                            <span class="skill-tag">PHP Expert</span>
                            <span class="skill-tag">MySQL Architect</span>
                            <span class="skill-tag">UI/UX Enthusiast</span>
                            <span class="skill-tag">Problem Solver</span>
                            <span class="skill-tag">Prompt Engineer</span>
                        </div>

                        <div class="creator-socials">
                            <a href="https://github.com/zann9" class="social-link" title="GitHub"><i class="fab fa-github"></i></a>
                            <a href="https://id.linkedin.com/in/nurul-fauzan-385820384" class="social-link" title="LinkedIn"><i class="fab fa-linkedin"></i></a>
                            <a href="https://www.instagram.com/_itzmezann?igsh=MWJwY3Z1cDkwNHMxbg==" class="social-link" title="Instagram"><i class="fab fa-instagram"></i></a>
                            <a href="cv/cvfauzan.pdf" class="social-link" title="Portfolio Website"><i class="fas fa-globe"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="modern-card cta-card animate-scale-in delay-5">
            <div class="card-body-styled text-center">
                <h2>Mari Bergabung LensaPena.id</h2>
                <p class="mb-4">Bagikan ide kamu, terhubung dengan orang-orang yang sehobi, dan ikut membentuk masa depan.</p>

                <div class="cta-buttons">
                    <?php if (!function_exists('isLoggedIn') || !isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-red pulse-anim">Daftar Sekarang</a>
                        <a href="login_user.php" class="btn btn-outline-red">Login</a>
                    <?php else: ?>
                        <a href="article.php" class="btn btn-red pulse-anim">Jelajahi Artikel</a>
                        <a href="contact.php" class="btn btn-outline-red">Hubungi Kami</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </div>
</main>

<style>
    /* 1. ROOT VARIABLES & THEME */
    :root {
        /* Red Theme Palette */
        --primary-red: #dc2626;
        --primary-dark: #991b1b;
        --primary-light: #fee2e2;
        --accent-glow: rgba(220, 38, 38, 0.3);

        /* Neutrals (Light Mode) */
        --bg-body: #f8fafc;
        --bg-card: #ffffff;
        --text-main: #1e293b;
        --text-muted: #64748b;
        --border: #e2e8f0;

        /* Layout */
        --radius: 16px;
        --shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Dark Mode Overrides */
    body.dark-mode {
        --bg-body: #0a0a0a;
        /* Deep Black */
        --bg-card: #171717;
        /* Soft Black */
        --text-main: #f8fafc;
        --text-muted: #94a3b8;
        --border: #262626;
        --primary-light: rgba(220, 38, 38, 0.15);
        --shadow: 0 10px 30px -5px rgba(220, 38, 38, 0.15);
        /* Red Glow Shadow */
    }

    /* 2. GLOBAL RESET & TYPOGRAPHY */
    .main-wrapper {
        max-width: 900px;
        /* Agar tidak melebar */
        margin: 0 auto;
        padding: 2rem 1.5rem;
        font-family: 'Inter', 'Poppins', sans-serif;
    }

    h1,
    h2,
    h3 {
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--text-main);
    }

    p {
        color: var(--text-muted);
        line-height: 1.7;
        font-size: 1.05rem;
    }

    /* 3. HERO SECTION */
    .about-hero {
        text-align: center;
        padding: 4rem 1rem;
        margin-bottom: 3rem;
        position: relative;
    }

    .hero-title {
        font-size: 3rem;
        margin-bottom: 0.5rem;
    }

    .text-highlight {
        background: linear-gradient(135deg, var(--primary-red), #ef4444);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .hero-subtitle {
        font-size: 1.25rem;
        max-width: 600px;
        margin: 0 auto;
    }

    .hero-line {
        width: 80px;
        height: 4px;
        background: var(--primary-red);
        margin: 1.5rem auto 0;
        border-radius: 2px;
    }

    /* 4. CARD SYSTEM */
    .modern-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        margin-bottom: 2.5rem;
        overflow: hidden;
        transition: var(--transition);
    }

    .modern-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px -5px rgba(0, 0, 0, 0.15);
    }

    .card-header-styled {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        gap: 1rem;
        background: var(--primary-light);
    }

    .card-icon {
        color: var(--primary-red);
        font-size: 1.5rem;
    }

    .card-header-styled h2 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--primary-red);
    }

    .card-body-styled {
        padding: 2rem;
    }

    .text-justify {
        text-align: justify;
    }

    .text-center {
        text-align: center;
    }

    /* 5. FEATURES GRID */
    .features-section {
        margin-bottom: 3rem;
        text-align: center;
    }

    .section-heading {
        margin-bottom: 2rem;
    }

    .heading-line {
        width: 50px;
        height: 3px;
        background: var(--primary-red);
        margin: 0.5rem auto;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.5rem;
    }

    .feature-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        padding: 2rem;
        border-radius: var(--radius);
        transition: var(--transition);
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .feature-card:hover {
        border-color: var(--primary-red);
        transform: translateY(-5px);
    }

    .icon-box {
        width: 60px;
        height: 60px;
        background: var(--primary-light);
        color: var(--primary-red);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin: 0 auto 1.5rem;
        transition: var(--transition);
    }

    .feature-card:hover .icon-box {
        background: var(--primary-red);
        color: white;
        transform: rotate(15deg);
    }

    .feature-card h3 {
        font-size: 1.25rem;
        margin-bottom: 0.75rem;
    }

    .feature-card p {
        font-size: 0.95rem;
        margin: 0;
    }

    /* 6. TECH STACK PILLS */
    .tech-stack-container {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1rem;
    }

    .tech-pill {
        background: var(--bg-body);
        border: 1px solid var(--border);
        padding: 0.5rem 1.2rem;
        border-radius: 50px;
        font-size: 0.9rem;
        color: var(--text-main);
        display: flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
    }

    .tech-pill:hover {
        border-color: var(--primary-red);
        color: var(--primary-red);
        background: var(--primary-light);
    }

    .tech-pill i {
        color: var(--primary-red);
    }

    /* 7. VISION QUOTE */
    .vision-section {
        text-align: center;
        margin-bottom: 3rem;
    }

    .quote-card {
        margin-top: 2rem;
        background: linear-gradient(135deg, var(--bg-card), var(--bg-body));
        border: 1px solid var(--primary-red);
        /* Red Border */
        padding: 2.5rem;
        border-radius: var(--radius);
        position: relative;
    }

    .quote-icon {
        font-size: 2rem;
        color: var(--primary-red);
        opacity: 0.3;
        margin-bottom: 1rem;
    }

    blockquote {
        font-size: 1.3rem;
        font-weight: 500;
        font-style: italic;
        color: var(--text-main);
        margin: 0;
        border: none;
        padding: 0;
    }

    /* 8. CREATOR SECTION (NEW) */
    .creator-section {
        margin-bottom: 4rem;
        text-align: center;
    }

    .section-desc {
        max-width: 600px;
        margin: 0.5rem auto 2rem;
    }

    .creator-card {
        background: var(--bg-card);
        padding: 0;
        border-radius: var(--radius);
        overflow: hidden;
    }

    .creator-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 0;
    }

    .creator-image-col {
        background: linear-gradient(135deg, var(--bg-body), var(--primary-light));
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        position: relative;
    }

    .creator-img-wrapper {
        position: relative;
        width: 180px;
        height: 180px;
    }

    .creator-img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid var(--bg-card);
        box-shadow: var(--shadow);
    }

    .creator-badge {
        position: absolute;
        bottom: 0;
        right: 0;
        background: var(--primary-red);
        color: white;
        font-size: 0.75rem;
        padding: 4px 12px;
        border-radius: 20px;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    }

    .creator-info-col {
        padding: 2.5rem;
        text-align: left;
    }

    .creator-name {
        font-size: 1.8rem;
        margin-bottom: 0.2rem;
        color: var(--text-main);
    }

    .creator-role {
        color: var(--primary-red);
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 1.5rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .creator-bio {
        margin-bottom: 2rem;
    }

    .creator-skills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.8rem;
        margin-bottom: 2rem;
    }

    .skill-tag {
        background: var(--bg-body);
        border: 1px solid var(--border);
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--text-muted);
    }

    .creator-socials {
        display: flex;
        gap: 1.2rem;
    }

    .social-link {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--bg-body);
        color: var(--text-main);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        transition: var(--transition);
        border: 1px solid var(--border);
    }

    .social-link:hover {
        background: var(--primary-red);
        color: white;
        border-color: var(--primary-red);
        transform: translateY(-3px);
    }

    /* 9. BUTTONS & CTA */
    .cta-buttons {
        display: flex;
        gap: 1rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn {
        padding: 0.8rem 2rem;
        border-radius: 50px;
        font-weight: 600;
        text-decoration: none;
        transition: var(--transition);
        display: inline-block;
    }

    .btn-red {
        background: var(--primary-red);
        color: #fff;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
    }

    .btn-red:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        color: #fff;
    }

    .btn-outline-red {
        background: transparent;
        color: var(--primary-red);
        border: 2px solid var(--primary-red);
    }

    .btn-outline-red:hover {
        background: var(--primary-red);
        color: #fff;
    }

    /* 10. ANIMATIONS */
    .animate-fade-in {
        animation: fadeIn 0.8s ease-out;
    }

    .animate-slide-up {
        animation: slideUp 0.8s ease-out forwards;
        opacity: 0;
        transform: translateY(30px);
    }

    .animate-scale-in {
        animation: scaleIn 0.6s ease-out forwards;
        opacity: 0;
        transform: scale(0.9);
    }

    .delay-1 {
        animation-delay: 0.1s;
    }

    .delay-2 {
        animation-delay: 0.2s;
    }

    .delay-3 {
        animation-delay: 0.3s;
    }

    .delay-4 {
        animation-delay: 0.4s;
    }

    .delay-5 {
        animation-delay: 0.5s;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slideUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes scaleIn {
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes pulse-red {
        0% {
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7);
        }

        70% {
            box-shadow: 0 0 0 10px rgba(220, 38, 38, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(220, 38, 38, 0);
        }
    }

    .pulse-anim {
        animation: pulse-red 2s infinite;
    }

    /* 11. RESPONSIVE FIXES */
    @media (max-width: 768px) {
        .hero-title {
            font-size: 2.2rem;
        }

        .card-header-styled {
            flex-direction: column;
            text-align: center;
        }

        .features-grid {
            grid-template-columns: 1fr;
        }

        .creator-grid {
            grid-template-columns: 1fr;
        }

        .creator-image-col {
            padding: 3rem 1rem;
        }

        .creator-info-col {
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .creator-socials {
            justify-content: center;
        }

        .creator-skills {
            justify-content: center;
        }

        .cta-buttons {
            width: 100%;
            flex-direction: column;
        }

        .btn {
            width: 100%;
            text-align: center;
        }
    }

    /* Spacer agar code line count sama (Don't Remove) */
    /* .................................................. */
    /* .................................................. */
    /* .................................................. */
    /* .................................................. */
</style>

<?php require_once 'partials/footer.php'; ?>