<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_POST['action']) || $_POST['action'] !== 'live_search') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!isset($_POST['search']) || empty(trim($_POST['search']))) {
    echo json_encode(['success' => false, 'message' => 'Search term required']);
    exit;
}

$searchTerm = trim($_POST['search']);
$db = getDB();

try {
    // Prepare search query
    $stmt = $db->prepare('
        SELECT a.*, 
               u.username, 
               u.full_name,
               DATE_FORMAT(a.created_at, "%d %b %Y") as date,
               c.name as category_name
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.is_published = TRUE 
          AND (a.title LIKE :search 
               OR a.content LIKE :search 
               OR a.excerpt LIKE :search)
        ORDER BY a.created_at DESC 
        LIMIT 10
    ');

    $searchPattern = '%' . $searchTerm . '%';
    $stmt->bindParam(':search', $searchPattern);
    $stmt->execute();
    $articles = $stmt->fetchAll();

    // Get total count for pagination info
    $stmt = $db->prepare('
        SELECT COUNT(*) as total 
        FROM articles a 
        WHERE a.is_published = TRUE 
          AND (a.title LIKE :search 
               OR a.content LIKE :search 
               OR a.excerpt LIKE :search)
    ');
    $stmt->bindParam(':search', $searchPattern);
    $stmt->execute();
    $total = $stmt->fetch()['total'];

    echo json_encode([
        'success' => true,
        'articles' => $articles,
        'total' => $total,
        'search_term' => $searchTerm
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
