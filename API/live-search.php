<?php
// api/live-search.php
require_once '../config.php';

// Hanya allow AJAX request
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    http_response_code(403);
    exit('Access denied');
}

// Block guest accounts
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'guest') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Guest accounts cannot use live search feature'
    ]);
    exit;
}

header('Content-Type: application/json');

$db = getDB();
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? max(1, min(20, intval($_GET['limit']))) : 10;

// Return empty if search query is too short
if (strlen($search) < 2) {
    echo json_encode([
        'success' => true,
        'articles' => [],
        'total' => 0
    ]);
    exit;
}

try {
    // Search query
    $search_term = "%{$search}%";

    $query = "
        SELECT a.id, 
               a.title, 
               a.slug, 
               a.excerpt,
               a.featured_image,
               a.published_at,
               a.views,
               u.username, 
               u.full_name, 
               c.name as category_name, 
               c.slug as category_slug,
               c.color as category_color,
               (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = TRUE) as comment_count,
               (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) as like_count
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.is_published = TRUE 
          AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)
        ORDER BY a.published_at DESC, a.created_at DESC
        LIMIT ?
    ";

    $stmt = $db->prepare($query);
    $stmt->bindValue(1, $search_term, PDO::PARAM_STR);
    $stmt->bindValue(2, $search_term, PDO::PARAM_STR);
    $stmt->bindValue(3, $search_term, PDO::PARAM_STR);
    $stmt->bindValue(4, $limit, PDO::PARAM_INT);
    $stmt->execute();

    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total count
    $count_query = "
        SELECT COUNT(*) as total
        FROM articles a 
        WHERE a.is_published = TRUE 
          AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)
    ";

    $count_stmt = $db->prepare($count_query);
    $count_stmt->bindValue(1, $search_term, PDO::PARAM_STR);
    $count_stmt->bindValue(2, $search_term, PDO::PARAM_STR);
    $count_stmt->bindValue(3, $search_term, PDO::PARAM_STR);
    $count_stmt->execute();
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Format articles data
    $formatted_articles = array_map(function ($article) {
        // Get thumbnail
        $thumbnail = $article['featured_image'];
        if (!$thumbnail && preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $article['excerpt'], $image_match)) {
            $thumbnail = $image_match['src'];
        }

        // Format excerpt
        $excerpt = strip_tags($article['excerpt']);
        $excerpt = strlen($excerpt) > 80 ? substr($excerpt, 0, 80) . '...' : $excerpt;

        return [
            'id' => $article['id'],
            'title' => $article['title'],
            'slug' => $article['slug'],
            'excerpt' => $excerpt,
            'thumbnail' => $thumbnail,
            'author' => $article['full_name'] ?: $article['username'],
            'category' => [
                'name' => $article['category_name'],
                'slug' => $article['category_slug'],
                'color' => $article['category_color']
            ],
            'date' => date('d M Y', strtotime($article['published_at'])),
            'stats' => [
                'views' => intval($article['views']),
                'comments' => intval($article['comment_count']),
                'likes' => intval($article['like_count'])
            ]
        ];
    }, $articles);

    echo json_encode([
        'success' => true,
        'articles' => $formatted_articles,
        'total' => $total,
        'showing' => count($formatted_articles)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search failed: ' . $e->getMessage()
    ]);
}
