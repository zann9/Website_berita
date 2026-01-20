<?php
// save_article.php
header('Content-Type: application/json');

// Simulasi penyimpanan draft
$draft = $_POST['draft'] ?? 0;
$title = $_POST['title'] ?? '';

if ($title) {
    // Simulasi ID artikel
    $article_id = rand(1000, 9999);

    echo json_encode([
        'success' => true,
        'message' => $draft ? 'Draft berhasil disimpan' : 'Artikel berhasil dipublikasikan',
        'id' => $article_id,
        'redirect' => $draft ? 'article_edit.php?id=' . $article_id : 'articles.php'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Judul tidak boleh kosong'
    ]);
}
