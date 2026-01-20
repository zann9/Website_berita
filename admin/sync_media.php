<?php
// admin/sync_media.php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('admin')) {
    die("Akses ditolak");
}

$db = getDB();
$folder_articles = '../uploads/articles/';
$user_id = $_SESSION['user_id'];
$count = 0;

// Ambil semua file di folder uploads/articles
$files = glob($folder_articles . "*.{jpg,jpeg,png,gif,webp}", GLOB_BRACE);

foreach ($files as $file) {
    $filename = basename($file);
    // Format path database (sesuaikan dengan logic media.php Anda)
    // Di media.php Anda pakai '../' + clean_path, jadi kita simpan 'uploads/articles/...'
    $db_filepath = 'uploads/articles/' . $filename;

    // Cek apakah sudah ada di DB
    $stmt = $db->prepare("SELECT id FROM media WHERE filename = ?");
    $stmt->execute([$filename]);

    if ($stmt->rowCount() == 0) {
        // Jika belum ada, Insert
        $filesize = filesize($file);
        $mime_type = mime_content_type($file);

        $insert = $db->prepare("INSERT INTO media (caption, filepath, filename, filesize, mime_type, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $insert->execute([
            $filename,      // Caption pakai nama file
            $db_filepath,   // Path
            $filename,      // Filename
            $filesize,
            $mime_type,
            $user_id
        ]);
        $count++;
    }
}

echo "Sinkronisasi Selesai. $count file baru ditambahkan ke galeri media.";
echo "<br><a href='media.php'>Kembali ke Media Gallery</a>";
