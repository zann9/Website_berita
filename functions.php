<?php
// Additional utility functions for Wakanda Graph

function generateExcerpt($content, $length = 200)
{
    $text = strip_tags($content);
    return strlen($text) <= $length ? $text : substr($text, 0, $length) . '...';
}

function formatFileSize($bytes)
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < 3) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

// 🔥 FIX: gunakan tabel articles + tag system yang benar
function getPostTags($articleId)
{
    $db = getDB();
    $stmt = $db->prepare('
        SELECT t.name, t.slug 
        FROM tags t 
        JOIN article_tag at ON t.id = at.tag_id 
        WHERE at.article_id = ?
        ORDER BY t.name
    ');
    $stmt->execute([$articleId]);
    return $stmt->fetchAll();
}

// Favorites
function getUserFavoritesCount($userId)
{
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

function getUserCommentsCount($userId)
{
    $db = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM comments WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

// 🔥 FIX: gunakan articles, bukan posts
function isPostFavorited($articleId, $userId)
{
    if (!$userId) return false;
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM favorites WHERE article_id = ? AND user_id = ?');
    $stmt->execute([$articleId, $userId]);
    return $stmt->fetch() !== false;
}

// Related posts
function getRelatedPosts($articleId, $limit = 3)
{
    $db = getDB();

    $stmt = $db->prepare('SELECT tag_id FROM article_tag WHERE article_id = ?');
    $stmt->execute([$articleId]);
    $tagIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($tagIds)) return [];

    $placeholders = implode(',', array_fill(0, count($tagIds), '?'));

    $stmt = $db->prepare("
        SELECT DISTINCT a.*, u.username
        FROM articles a
        LEFT JOIN users u ON a.author_id = u.id
        JOIN article_tag at ON a.id = at.article_id
        WHERE at.tag_id IN ($placeholders)
          AND a.id != ?
          AND a.published = TRUE
        ORDER BY a.created_at DESC
        LIMIT ?
    ");

    $params = array_merge($tagIds, [$articleId, $limit]);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

// Search
function searchPosts($query, $limit = 20)
{
    $db = getDB();
    $searchTerm = '%' . $query . '%';

    $stmt = $db->prepare('
        SELECT a.*, u.username 
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)
          AND a.published = TRUE
        ORDER BY a.created_at DESC 
        LIMIT ?
    ');
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit]);

    return $stmt->fetchAll();
}

// Archive
function getMonthlyArchives()
{
    $db = getDB();
    $stmt = $db->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS count
        FROM articles
        WHERE published = TRUE
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    return $stmt->fetchAll();
}

function getPostsByMonth($yearMonth)
{
    $db = getDB();
    $stmt = $db->prepare('
        SELECT a.*, u.username 
        FROM articles a
        LEFT JOIN users u ON a.author_id = u.id
        WHERE DATE_FORMAT(a.created_at, "%Y-%m") = ?
          AND a.published = TRUE
        ORDER BY a.created_at DESC
    ');
    $stmt->execute([$yearMonth]);
    return $stmt->fetchAll();
}

// Email validator
function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate random string
function generateRandomString($length = 10)
{
    return bin2hex(random_bytes($length / 2));
}

// IP
function getClientIP()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return $_SERVER['HTTP_X_FORWARDED_FOR'];
    return $_SERVER['REMOTE_ADDR'];
}

// SECURITY LOG
function logSecurityEvent($event, $details = '')
{
    $db = getDB();
    $ip = getClientIP();
    $stmt = $db->prepare('INSERT INTO logs (message) VALUES (?)');
    $stmt->execute(['SECURITY: ' . $event . ' | IP: ' . $ip . ' | ' . $details]);
}

// Rate limit
function checkRateLimit($action, $limit = 10, $timeframe = 3600)
{
    $db = getDB();
    $ip = getClientIP();

    $stmt = $db->prepare('
        DELETE FROM logs 
        WHERE message LIKE "RATE:%" 
        AND created_at < DATE_SUB(NOW(), INTERVAL ? SECOND)
    ');
    $stmt->execute([$timeframe]);

    $stmt = $db->prepare('
        SELECT COUNT(*) 
        FROM logs 
        WHERE message LIKE ? 
          AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ');
    $stmt->execute(["RATE:$action:$ip%", $timeframe]);

    if ($stmt->fetchColumn() >= $limit) {
        logSecurityEvent("Rate limit exceeded", $action);
        return false;
    }

    $stmt = $db->prepare('INSERT INTO logs (message) VALUES (?)');
    $stmt->execute(["RATE:$action:$ip"]);

    return true;
}
