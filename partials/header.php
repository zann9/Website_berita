<?php
// =================================================================================
// FILE: header.php
// SISTEM: Wakanda Blog Administration Panel
// DESKRIPSI: Header global yang responsif, modern, dan mendukung Dark Mode.
// =================================================================================

// 1. KONFIGURASI PATH & DATABASE
// ---------------------------------------------------------------------------------
$basePath = isset($basePath) ? $basePath : '';
$config_path = __DIR__ . '/../config.php';

// Cek keberadaan file config
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    // Fallback jika struktur folder berbeda
    if (file_exists('config.php')) {
        require_once 'config.php';
    }
}

// 2. INISIALISASI SESSION
// ---------------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. FUNGSI UTILITAS & HELPER (Auth & Role Check)
// ---------------------------------------------------------------------------------
if (!function_exists('isLoggedIn')) {
    /**
     * Memeriksa apakah pengguna sudah login
     * @return bool
     */
    function isLoggedIn()
    {
        return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
}

if (!function_exists('hasRole')) {
    /**
     * Memeriksa role pengguna
     * @param string $role
     * @return bool
     */
    function hasRole($role)
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
}

if (!function_exists('getCurrentUser')) {
    /**
     * Mengambil data pengguna dari session
     * @return array|null
     */
    function getCurrentUser()
    {
        return $_SESSION['user'] ?? null;
    }
}

// 4. KONSTANTA DEFAULT
// ---------------------------------------------------------------------------------
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Wakanda Blog');
}

// Deteksi Halaman Aktif untuk Navigasi
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME; ?></title>

    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Administrator dashboard and management system'; ?>">

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⚡</text></svg>">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ====================================================================
        1. CSS VARIABLES & THEME CONFIGURATION
        ====================================================================
        Mengatur palet warna, spacing, border-radius, dan efek bayangan
        untuk mode Terang (Light) dan Gelap (Dark).
        */
        :root {
            /* Warna Utama (Brand Identity) */
            --primary-color: #e63946;
            /* Merah Modern */
            --primary-hover: #d62828;
            /* Merah Gelap untuk Hover */
            --primary-light: #ff6b6b;
            /* Merah Terang untuk Aksen */
            --primary-soft: rgba(230, 57, 70, 0.1);

            /* Warna Sekunder & Netral */
            --secondary-color: #1d3557;
            /* Biru Tua Elegan */
            --text-main: #111827;
            /* Hampir Hitam */
            --text-muted: #6b7280;
            /* Abu-abu Teks */
            --text-light: #9ca3af;
            /* Abu-abu Terang */

            /* Backgrounds */
            --bg-body: #f3f4f6;
            /* Abu-abu Sangat Muda */
            --bg-card: #ffffff;
            /* Putih Murni */
            --bg-glass: rgba(255, 255, 255, 0.95);
            /* Efek Kaca */

            /* Borders & Separators */
            --border-color: #e5e7eb;
            --border-hover: #d1d5db;

            /* Utility Colors */
            --color-success: #10b981;
            --color-warning: #f59e0b;
            --color-danger: #ef4444;
            --color-info: #3b82f6;

            /* Spacing & Layout */
            --header-height: 70px;
            --container-width: 1280px;
            /* Lebar Maksimal Konten */
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --radius-full: 9999px;

            /* Shadows (Efek Kedalaman) */
            --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-glow: 0 0 15px rgba(230, 57, 70, 0.3);

            /* Transitions */
            --transition-fast: 0.15s ease;
            --transition-normal: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-smooth: 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ====================================================================
        2. DARK MODE OVERRIDES
        ====================================================================
        Mengganti variabel warna saat class .dark-theme aktif.
        */
        body.dark-theme {
            /* Override Warna Utama */
            --primary-color: #ff4d5a;
            /* Merah Neon untuk Dark Mode */
            --primary-hover: #ff6b76;
            --primary-soft: rgba(255, 77, 90, 0.15);

            /* Override Backgrounds */
            --bg-body: #0f172a;
            /* Biru Malam Gelap */
            --bg-card: #1e293b;
            /* Slate Gelap */
            --bg-glass: rgba(30, 41, 59, 0.95);

            /* Override Teks */
            --text-main: #f8fafc;
            /* Putih Terang */
            --text-muted: #94a3b8;
            /* Abu-abu Slate */
            --text-light: #64748b;

            /* Override Borders */
            --border-color: #334155;
            --border-hover: #475569;

            /* Override Shadows */
            --shadow-xs: 0 1px 2px 0 rgba(0, 0, 0, 0.3);
            --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.4);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
        }

        /* ====================================================================
        3. GLOBAL RESET & BASE STYLES
        ====================================================================
        */
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
            /* Mencegah scroll horizontal tidak sengaja */
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--text-light);
            border-radius: var(--radius-full);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-color);
        }

        /* Utility Helper Classes */
        .container-fluid {
            width: 100%;
            padding-right: 1.5rem;
            padding-left: 1.5rem;
            margin-right: auto;
            margin-left: auto;
        }

        /* Container yang membatasi lebar agar lurus dengan konten */
        .container-header {
            max-width: var(--container-width);
            margin: 0 auto;
            width: 100%;
            height: 100%;
        }

        /* Typography Helpers */
        .fw-bold {
            font-weight: 700 !important;
        }

        .fw-medium {
            font-weight: 500 !important;
        }

        .text-primary {
            color: var(--primary-color) !important;
        }

        /* ====================================================================
        4. HEADER COMPONENT STYLES
        ====================================================================
        */
        .admin-header {
            height: var(--header-height);
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 1000;
            /* Layer paling atas */
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-normal);

            /* Efek kaca buram modern */
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        /* Header Container: Menggunakan Flexbox untuk alignment sempurna */
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            padding: 0 1.5rem;
        }

        /* --------------------------------------------------------------------
        4.1. LOGO SECTION
        --------------------------------------------------------------------
        */
        .header-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-main);
            transition: var(--transition-fast);
            z-index: 1002;
            /* Di atas elemen lain */
        }

        .header-brand:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            box-shadow: var(--shadow-glow);
            position: relative;
            overflow: hidden;
        }

        /* Animasi kilau pada logo */
        .brand-icon::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(to bottom right,
                    rgba(255, 255, 255, 0) 0%,
                    rgba(255, 255, 255, 0.3) 50%,
                    rgba(255, 255, 255, 0) 100%);
            transform: rotate(45deg) translate(-100%, -100%);
            transition: transform 0.6s ease;
        }

        .header-brand:hover .brand-icon::after {
            transform: rotate(45deg) translate(100%, 100%);
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .brand-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.1rem;
            letter-spacing: -0.5px;
        }

        .brand-subtitle {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* --------------------------------------------------------------------
        4.2. NAVIGATION MENU (Desktop & Mobile Wrapper)
        --------------------------------------------------------------------
        */
        .header-nav {
            flex: 1;
            display: flex;
            justify-content: center;
            /* Menu di tengah untuk desktop */
            margin: 0 2rem;
        }

        .nav-list {
            display: flex;
            align-items: center;
            gap: 8px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.6rem 1rem;
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.95rem;
            border-radius: var(--radius-full);
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }

        /* Hover Effect: Background subtle */
        .nav-link:hover {
            color: var(--primary-color);
            background-color: var(--primary-soft);
        }

        /* Active State Style */
        .nav-link.active {
            color: var(--primary-color);
            background-color: var(--primary-soft);
            font-weight: 600;
            box-shadow: inset 0 0 0 1px rgba(230, 57, 70, 0.1);
        }

        .nav-link i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }

        .nav-link:hover i {
            transform: translateY(-2px);
        }

        .badge-admin {
            background-color: var(--primary-color);
            color: white;
            font-size: 0.65rem;
            padding: 2px 8px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-left: 5px;
            text-transform: uppercase;
        }

        /* --------------------------------------------------------------------
        4.3. RIGHT ACTIONS (User & Theme Toggle)
        --------------------------------------------------------------------
        */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            z-index: 1002;
            /* Pastikan tombol user bisa diklik */
        }

        /* ... CSS sebelumnya ... */

        /* NOTIFICATION BADGE STYLE (PERBAIKAN) */
        .notification-wrapper {
            position: relative;
            display: inline-flex;
        }

        .btn-notif {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-normal);
            font-size: 1.1rem;
            position: relative;
            /* Penting untuk posisi absolute badge */
        }

        .btn-notif:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            background-color: var(--bg-body);
        }

        /* Badge Merah Angka */
        .badge-count {
            position: absolute;
            top: -2px;
            right: -2px;
            background-color: var(--color-danger);
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            min-width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--bg-card);
            /* Border putih agar kontras */
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            animation: popIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            z-index: 10;
        }

        @keyframes popIn {
            0% {
                transform: scale(0);
            }

            100% {
                transform: scale(1);
            }
        }

        /* ... CSS selanjutnya ... */

        /* Theme Toggle Button */
        .btn-theme-toggle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid var(--border-color);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-normal);
            font-size: 1.1rem;
            position: relative;
            overflow: hidden;
        }

        .btn-theme-toggle:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            background-color: var(--bg-body);
            transform: rotate(15deg);
        }

        /* User Profile Trigger */
        .user-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 4px;
            border-radius: var(--radius-full);
            border: 1px solid transparent;
            transition: var(--transition-normal);
        }

        .user-trigger:hover {
            background-color: var(--bg-body);
            border-color: var(--border-color);
        }

        .user-avatar-box {
            position: relative;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: 2px solid var(--bg-card);
            box-shadow: 0 0 0 2px var(--border-color);
            overflow: hidden;
            transition: var(--transition-normal);
        }

        .user-trigger:hover .user-avatar-box {
            box-shadow: 0 0 0 2px var(--primary-color);
            transform: scale(1.05);
        }

        .user-avatar-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-info-text {
            display: flex;
            flex-direction: column;
            text-align: right;
            margin-right: 4px;
        }

        /* Sembunyikan teks user di layar sangat kecil */
        @media (max-width: 768px) {
            .user-info-text {
                display: none;
            }
        }

        .user-name-display {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-main);
            line-height: 1.2;
        }

        .user-role-display {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        /* Notifications (Optional) */
        .btn-notif {
            position: relative;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            background: transparent;
            border: none;
            cursor: pointer;
            transition: var(--transition-normal);
            border-radius: 50%;
        }

        .btn-notif:hover {
            color: var(--primary-color);
            background-color: var(--bg-body);
        }

        .badge-dot {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 10px;
            height: 10px;
            background-color: var(--color-danger);
            border: 2px solid var(--bg-card);
            border-radius: 50%;
            animation: pulse-red 2s infinite;
        }

        @keyframes pulse-red {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }

            70% {
                transform: scale(1);
                box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        /* --------------------------------------------------------------------
        4.4. DROPDOWN MENUS (Desktop)
        --------------------------------------------------------------------
        */
        .dropdown-wrapper {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: 120%;
            right: 0;
            width: 240px;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            padding: 8px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.2s ease-in-out;
            z-index: 1100;
        }

        /* Show Dropdown on Hover Container */
        .dropdown-wrapper:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
            top: 110%;
            /* Sedikit jarak */
        }

        /* Dropdown Header */
        .dropdown-header {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 8px;
        }

        .dropdown-title {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-main);
            display: block;
        }

        .dropdown-subtitle {
            font-size: 0.75rem;
            color: var(--text-muted);
            display: block;
        }

        /* Dropdown Items */
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: var(--radius-md);
            transition: var(--transition-fast);
        }

        .dropdown-item:hover {
            background-color: var(--bg-body);
            color: var(--primary-color);
            transform: translateX(4px);
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        .dropdown-item.danger:hover {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--color-danger);
        }

        /* ====================================================================
        5. MOBILE MENU & RESPONSIVENESS (THE CRITICAL FIX)
        ====================================================================
        Ini adalah bagian utama untuk memperbaiki tampilan mobile yang "garapi".
        */

        /* Tombol Hamburger (Hanya muncul di Mobile) */
        .mobile-toggle-btn {
            display: none;
            /* Default hidden */
            background: transparent;
            border: none;
            color: var(--text-main);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 8px;
            border-radius: var(--radius-md);
            transition: var(--transition-fast);
        }

        .mobile-toggle-btn:hover {
            background-color: var(--bg-body);
            color: var(--primary-color);
        }

        /* MEDIA QUERIES 
        Breakpoint: 992px (Tablet/Mobile Landscape ke bawah)
        */
        @media (max-width: 992px) {

            /* 1. Layout Container Header */
            .header-content {
                /* Mengubah susunan menjadi: Hamburger - Logo - Actions */
                /* Kita pakai Grid atau Flex dengan gap */
                justify-content: space-between;
                position: relative;
                /* Penting untuk absolute positioning menu */
            }

            /* 2. Tampilkan Tombol Hamburger */
            .mobile-toggle-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                order: 1;
                /* Paling kiri */
                margin-right: 15px;
            }

            /* 3. Geser Brand ke posisi setelah Hamburger */
            .header-brand {
                order: 2;
                margin-right: auto;
                /* Mendorong Actions ke kanan */
            }

            /* 4. Actions (User/Theme) tetap di kanan */
            .header-actions {
                order: 3;
            }

            /* Sembunyikan teks nama user agar muat */
            .user-info-text {
                display: none;
            }

            /* 5. TRANSFORMASI NAV MENU MENJADI MOBILE DRAWER / DROPDOWN
            Inilah fix utama agar tidak "numpuk" (overlapping).
            */
            .header-nav {
                position: absolute;
                top: var(--header-height);
                /* Tepat di bawah header */
                left: 0;
                width: 100%;
                background-color: var(--bg-card);
                /* Background solid, bukan transparan */
                border-bottom: 1px solid var(--border-color);
                padding: 0;
                margin: 0;

                /* Animasi Slide Down */
                max-height: 0;
                overflow: hidden;
                opacity: 0;
                visibility: hidden;
                transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);

                /* Shadow agar terlihat melayang di atas konten */
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
                z-index: 999;
            }

            /* Class Active untuk memunculkan menu via JS */
            .header-nav.active {
                max-height: 500px;
                /* Cukup tinggi untuk konten */
                opacity: 1;
                visibility: visible;
                padding: 1.5rem;
            }

            /* Ubah Nav List menjadi Vertikal */
            .nav-list {
                flex-direction: column;
                align-items: stretch;
                /* Lebar penuh */
                gap: 10px;
            }

            /* Styling Item Nav di Mobile */
            .nav-link {
                padding: 12px 16px;
                border-radius: var(--radius-md);
                background-color: var(--bg-body);
                /* Sedikit kontras */
                justify-content: flex-start;
                /* Rata kiri */
            }

            .nav-link.active {
                background-color: var(--primary-color);
                color: white;
                /* Teks putih untuk active state di mobile */
                box-shadow: 0 4px 6px -1px rgba(230, 57, 70, 0.3);
            }

            .nav-link.active i {
                color: white;
            }

            .badge-admin {
                margin-left: auto;
                /* Geser badge ke paling kanan */
                background-color: rgba(255, 255, 255, 0.2);
                /* Semi transparan */
            }
        }

        /* Responsive Tambahan untuk Layar Sangat Kecil (HP) */
        @media (max-width: 480px) {
            .brand-text {
                display: none;
                /* Sembunyikan teks logo jika terlalu sempit */
            }

            .header-content {
                padding: 0 1rem;
            }
        }

        /* ====================================================================
        6. BUTTON COMPONENT STYLES
        ====================================================================
        */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.6rem 1.2rem;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: var(--radius-md);
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition-normal);
            border: 1px solid transparent;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(230, 57, 70, 0.2);
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 10px -1px rgba(230, 57, 70, 0.3);
        }

        .btn-secondary {
            background-color: var(--bg-body);
            color: var(--text-main);
            border-color: var(--border-color);
        }

        .btn-secondary:hover {
            background-color: var(--border-color);
            color: var(--text-main);
        }

        .btn-outline {
            background-color: transparent;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* ====================================================================
        7. ANIMATIONS
        ====================================================================
        */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
    </style>
</head>

<body class="<?php echo isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'true' ? 'dark-theme' : ''; ?>">

    <header class="admin-header fade-in">
        <div class="container-header">
            <div class="header-content">

                <button class="mobile-toggle-btn" id="mobile-menu-toggle" aria-label="Toggle Navigation">
                    <i class="fas fa-bars"></i>
                </button>

                <a href="<?php echo isLoggedIn() ? 'index.php' : 'index.php'; ?>" class="header-brand">
                    <div class="brand-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="brand-text">
                        <span class="brand-title"><?php echo SITE_NAME; ?></span>
                        <span class="brand-subtitle">Welcome</span>
                    </div>
                </a>

                <nav class="header-nav" id="main-nav">
                    <ul class="nav-list">

                        <!-- Menu untuk SEMUA PENGUNJUNG (PUBLIC) -->
                        <li class="nav-item">
                            <a href="<?php echo $in_admin_folder ? '../index.php' : 'index.php'; ?>"
                                class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                                <i class="fas fa-home"></i>
                                <span>Beranda</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="<?php echo $in_admin_folder ? '../about.php' : 'about.php'; ?>"
                                class="nav-link <?php echo $current_page == 'about.php' ? 'active' : ''; ?>">
                                <i class="fas fa-info-circle"></i>
                                <span>Tentang</span>
                            </a>
                        </li>

                        <!-- Menu untuk pengguna yang sudah login -->
                        <?php if (isLoggedIn()): ?>
                            <?php
                            $user = getCurrentUser();
                            $role = $user['role'] ?? 'user';

                            // Cek apakah script berjalan di folder /admin/
                            $in_admin_folder = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;

                            // Tentukan URL untuk halaman admin
                            $dashboard_url = $in_admin_folder ? 'dashboard.php' : 'admin/dashboard.php';
                            $settings_url = $in_admin_folder ? 'settings.php' : 'admin/settings.php';
                            $users_url = $in_admin_folder ? 'users.php' : 'admin/users.php';
                            ?>

                            <?php if ($role === 'admin' || $role === 'super_admin'): ?>
                                <!-- Menu admin -->
                                <li class="nav-item">
                                    <a href="<?php echo $dashboard_url; ?>" class="nav-link <?php echo strpos($current_page, 'dashboard') !== false ? 'active' : ''; ?>">
                                        <i class="fas fa-tachometer-alt"></i>
                                        <span>Dashboard</span>
                                        <span class="badge-admin">Admin</span>
                                    </a>
                                </li>

                                <?php if ($in_admin_folder): ?>
                                    <li class="nav-item">
                                        <a href="<?php echo $users_url; ?>" class="nav-link <?php echo strpos($current_page, 'users') !== false ? 'active' : ''; ?>">
                                            <i class="fas fa-users"></i>
                                            <span>Users</span>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <li class="nav-item">
                                    <a href="<?php echo $settings_url; ?>" class="nav-link <?php echo strpos($current_page, 'settings') !== false ? 'active' : ''; ?>">
                                        <i class="fas fa-cog"></i>
                                        <span>Pengaturan</span>
                                    </a>
                                </li>
                            <?php else: ?>
                                <!-- Menu user biasa -->
                                <li class="nav-item">
                                    <a href="<?php echo $in_admin_folder ? '../profile.php' : 'profile.php'; ?>"
                                        class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                                        <i class="fas fa-user-circle"></i>
                                        <span>Profil Saya</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </nav>

                <div class="header-actions">

                    <button class="btn-theme-toggle" id="theme-toggle" title="Ubah Mode Tampilan">
                        <i class="fas fa-moon"></i>
                    </button>

                    <?php if (isLoggedIn()): ?>
                        <?php
                        // HITUNG NOTIFIKASI BELUM DIBACA
                        $unreadCount = 0;

                        // 1. Cek Fungsi Helper Global
                        if (function_exists('getUnreadNotificationCount')) {
                            $unreadCount = getUnreadNotificationCount();
                        }
                        // 2. Fallback: Query Manual jika fungsi tidak ada
                        elseif (isset($_SESSION['user_id'])) {
                            try {
                                // Pastikan koneksi database ada
                                if (!isset($db)) $db = getDB();

                                // Query hitung unread (sesuaikan nama tabel 'notifications' dan kolom 'is_read')
                                $stmtNotif = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                                $stmtNotif->execute([$_SESSION['user_id']]);
                                $unreadCount = $stmtNotif->fetchColumn();
                            } catch (Exception $e) {
                                $unreadCount = 0; // Silent fail agar tidak error
                            }
                        }
                        ?>

                        <?php if (isLoggedIn() && !hasRole('admin')): ?>

                            <div class="notification-wrapper">
                                <a href="notifications.php" class="btn-notif" title="Notifikasi">
                                    <i class="fas fa-bell"></i>

                                    <?php if (isset($unreadCount) && $unreadCount > 0): ?>
                                        <span class="badge-count">
                                            <?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </div>

                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (isLoggedIn()): ?>
                        <?php
                        // Persiapan Data User
                        $user = getCurrentUser();
                        $displayName = $user['full_name'] ?? $user['username'];
                        $displayRole = $user['role'] ?? 'Guest';

                        // Logic Avatar
                        $avatarPath = $user['avatar'] ?? '';
                        $avatarPath = ltrim($avatarPath, '/');
                        $avatarExists = !empty($avatarPath);
                        $finalAvatar = $avatarExists ? $avatarPath : 'assets/img/default-avatar.png';
                        $initials = strtoupper(substr($displayName, 0, 2));
                        ?>

                        <div class="dropdown-wrapper">
                            <div class="user-trigger">
                                <div class="user-info-text">
                                    <span class="user-name-display"><?php echo htmlspecialchars($displayName); ?></span>
                                    <span class="user-role-display"><?php echo htmlspecialchars($displayRole); ?></span>
                                </div>
                                <div class="user-avatar-box">
                                    <?php if ($avatarExists): ?>
                                        <img src="<?php echo htmlspecialchars($finalAvatar); ?>" alt="User" class="user-avatar-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="display:none; width:100%; height:100%; background:#ccc; align-items:center; justify-content:center; font-weight:bold; color:#555;">
                                            <?php echo $initials; ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="width:100%; height:100%; background:linear-gradient(45deg, #e63946, #f1faee); display:flex; align-items:center; justify-content:center; font-weight:bold; color:#e63946;">
                                            <?php echo $initials; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <i class="fas fa-chevron-down" style="font-size: 0.7rem; color: var(--text-muted); margin-left: 4px;"></i>
                            </div>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">
                                    <span class="dropdown-title">Akun Saya</span>
                                    <span class="dropdown-subtitle">Kelola preferensi akun</span>
                                </div>

                                <?php
                                // Pastikan session sudah dimulai
                                if (session_status() === PHP_SESSION_NONE) {
                                    session_start();
                                }

                                // Tentukan link profil berdasarkan role dengan pengecekan yang aman
                                $profileLink = 'profile.php'; // Default untuk user

                                // Cek apakah user_role ada di session
                                if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
                                    $profileLink = 'profileadmin.php';
                                }
                                // Jika tidak ada session user_role, default ke profile.php
                                ?>

                                <a href="<?php echo $profileLink; ?>" class="dropdown-item">
                                    <i class="fas fa-user"></i> Profil
                                </a>

                                <?php
                                // Ganti 'role' dengan nama session level user Anda (misal: 'level', 'akses', dll)
                                // Ganti 'user' dengan value untuk user biasa di database Anda
                                if (isset($_SESSION['role']) && $_SESSION['role'] == 'user'):
                                ?>

                                    <a href="notifications.php" class="dropdown-item">
                                        <i class="fas fa-bell"></i> Notifikasi
                                        <?php
                                        // Pastikan $unreadCount sudah didefinisikan sebelumnya
                                        // Logic query database sebaiknya juga ditaruh di dalam if role == 'user' agar tidak memberatkan admin
                                        if (isset($unreadCount) && $unreadCount > 0): ?>
                                            <span class="badge-admin" style="margin-left: auto; background: var(--color-danger);">
                                                <?php echo $unreadCount; ?>
                                            </span>
                                        <?php endif; ?>
                                    </a>

                                <?php endif; ?>

                                <div style="border-top: 1px solid var(--border-color); margin: 6px 0;"></div>

                                <a href="logout.php" class="dropdown-item danger">
                                    <i class="fas fa-sign-out-alt"></i> Keluar
                                </a>
                            </div>
                        </div>

                    <?php else: ?>
                        <div style="display:flex; gap:10px;">
                            <a href="login_user.php" class="btn btn-outline">Masuk</a>
                            <a href="register.php" class="btn btn-primary">Daftar</a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </header>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // 1. MOBILE MENU TOGGLE LOGIC
            const mobileToggle = document.getElementById('mobile-menu-toggle');
            const mainNav = document.getElementById('main-nav');
            const toggleIcon = mobileToggle.querySelector('i');

            if (mobileToggle && mainNav) {
                mobileToggle.addEventListener('click', function(e) {
                    e.stopPropagation(); // Mencegah event bubbling

                    // Toggle Class Active
                    mainNav.classList.toggle('active');

                    // Ubah Ikon Hamburger <-> Times (X)
                    if (mainNav.classList.contains('active')) {
                        toggleIcon.classList.remove('fa-bars');
                        toggleIcon.classList.add('fa-times');
                        mobileToggle.style.color = 'var(--primary-color)';
                    } else {
                        toggleIcon.classList.remove('fa-times');
                        toggleIcon.classList.add('fa-bars');
                        mobileToggle.style.color = 'var(--text-main)';
                    }
                });

                // Tutup menu saat klik di luar area
                document.addEventListener('click', function(e) {
                    if (!mainNav.contains(e.target) && !mobileToggle.contains(e.target)) {
                        mainNav.classList.remove('active');
                        toggleIcon.classList.remove('fa-times');
                        toggleIcon.classList.add('fa-bars');
                        mobileToggle.style.color = 'var(--text-main)';
                    }
                });
            }

            // 2. THEME TOGGLE LOGIC (Dark/Light Mode)
            const themeToggleBtn = document.getElementById('theme-toggle');
            const themeIcon = themeToggleBtn.querySelector('i');
            const body = document.body;

            // Fungsi Helper untuk Set Cookie
            function setCookie(name, value, days) {
                let expires = "";
                if (days) {
                    const date = new Date();
                    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                    expires = "; expires=" + date.toUTCString();
                }
                document.cookie = name + "=" + (value || "") + expires + "; path=/";
            }

            const themeToggles = document.querySelectorAll('[data-theme-toggle]'); // Mencari semua elemen dengan atribut ini
            themeToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    // ... logika ganti tema ...
                });
            });

            // Fungsi Helper untuk Get Cookie
            function getCookie(name) {
                const nameEQ = name + "=";
                const ca = document.cookie.split(';');
                for (let i = 0; i < ca.length; i++) {
                    let c = ca[i];
                    while (c.charAt(0) == ' ') c = c.substring(1, c.length);
                    if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
                }
                return null;
            }

            // Cek Preferensi Awal (Cookie -> LocalStorage -> System)
            const savedTheme = getCookie('dark_mode') || localStorage.getItem('theme');
            const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

            // Terapkan Tema Awal
            if (savedTheme === 'true' || savedTheme === 'dark' || (!savedTheme && systemPrefersDark)) {
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            }

            // Event Listener Click
            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', function() {
                    body.classList.toggle('dark-theme');
                    const isDark = body.classList.contains('dark-theme');

                    // Animasi Icon Rotate
                    themeToggleBtn.style.transform = 'rotate(180deg)';
                    setTimeout(() => {
                        themeToggleBtn.style.transform = 'rotate(0deg)';
                        if (isDark) {
                            themeIcon.classList.remove('fa-moon');
                            themeIcon.classList.add('fa-sun');
                        } else {
                            themeIcon.classList.remove('fa-sun');
                            themeIcon.classList.add('fa-moon');
                        }
                    }, 200);

                    // Simpan Preferensi
                    setCookie('dark_mode', isDark, 30);
                    localStorage.setItem('theme', isDark ? 'dark' : 'light');
                });
            }
        });
    </script>
</body>

</html>