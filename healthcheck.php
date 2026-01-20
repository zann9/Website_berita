<?php
/**
 * Wakanda Graph - Health Check
 * Simple health check endpoint for monitoring
 */

// Include configuration
require_once 'config.php';

// Set content type
header('Content-Type: application/json');

// Initialize response
$response = [
    'status' => 'healthy',
    'timestamp' => date('c'),
    'checks' => []
];

// Database check
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Test database connection
    $stmt = $pdo->query("SELECT 1");
    $result = $stmt->fetch();

    $response['checks']['database'] = [
        'status' => 'healthy',
        'message' => 'Database connection successful'
    ];
} catch (PDOException $e) {
    $response['status'] = 'unhealthy';
    $response['checks']['database'] = [
        'status' => 'unhealthy',
        'message' => 'Database connection failed: ' . $e->getMessage()
    ];
}

// File system check
$writableDirs = ['uploads', 'cache', 'logs'];
foreach ($writableDirs as $dir) {
    if (is_writable($dir)) {
        $response['checks']['filesystem_' . $dir] = [
            'status' => 'healthy',
            'message' => "Directory '{$dir}' is writable"
        ];
    } else {
        $response['status'] = 'unhealthy';
        $response['checks']['filesystem_' . $dir] = [
            'status' => 'unhealthy',
            'message' => "Directory '{$dir}' is not writable"
        ];
    }
}

// PHP extensions check
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'curl', 'gd'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $response['checks']['extension_' . $ext] = [
            'status' => 'healthy',
            'message' => "PHP extension '{$ext}' is loaded"
        ];
    } else {
        $response['status'] = 'unhealthy';
        $response['checks']['extension_' . $ext] = [
            'status' => 'unhealthy',
            'message' => "PHP extension '{$ext}' is not loaded"
        ];
    }
}

// Memory usage check
$memoryUsage = memory_get_peak_usage(true);
$memoryLimit = ini_get('memory_limit');
$memoryLimitBytes = convertToBytes($memoryLimit);

if ($memoryLimitBytes > 0 && $memoryUsage > $memoryLimitBytes * 0.9) {
    $response['status'] = 'warning';
    $response['checks']['memory'] = [
        'status' => 'warning',
        'message' => 'Memory usage is high: ' . formatBytes($memoryUsage) . ' / ' . $memoryLimit
    ];
} else {
    $response['checks']['memory'] = [
        'status' => 'healthy',
        'message' => 'Memory usage: ' . formatBytes($memoryUsage)
    ];
}

// Disk space check
$diskFree = disk_free_space('/');
$diskTotal = disk_total_space('/');
$diskUsedPercent = (($diskTotal - $diskFree) / $diskTotal) * 100;

if ($diskUsedPercent > 90) {
    $response['status'] = 'warning';
    $response['checks']['disk_space'] = [
        'status' => 'warning',
        'message' => 'Disk space usage is high: ' . round($diskUsedPercent, 2) . '%'
    ];
} else {
    $response['checks']['disk_space'] = [
        'status' => 'healthy',
        'message' => 'Disk space usage: ' . round($diskUsedPercent, 2) . '%'
    ];
}

// Response time check
$startTime = $_SERVER['REQUEST_TIME_FLOAT'];
$endTime = microtime(true);
$responseTime = ($endTime - $startTime) * 1000; // in milliseconds

if ($responseTime > 1000) { // More than 1 second
    $response['status'] = 'warning';
    $response['checks']['response_time'] = [
        'status' => 'warning',
        'message' => 'Response time is slow: ' . round($responseTime, 2) . 'ms'
    ];
} else {
    $response['checks']['response_time'] = [
        'status' => 'healthy',
        'message' => 'Response time: ' . round($responseTime, 2) . 'ms'
    ];
}

// Set HTTP status code
if ($response['status'] === 'unhealthy') {
    http_response_code(503);
} elseif ($response['status'] === 'warning') {
    http_response_code(200); // Still return 200 for warnings
} else {
    http_response_code(200);
}

// Output JSON response
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

/**
 * Convert PHP ini size to bytes
 */
function convertToBytes($size) {
    $unit = strtolower(substr($size, -1));
    $value = (int) $size;

    switch ($unit) {
        case 'g':
            $value *= 1024 * 1024 * 1024;
            break;
        case 'm':
            $value *= 1024 * 1024;
            break;
        case 'k':
            $value *= 1024;
            break;
    }

    return $value;
}

/**
 * Format bytes to human readable format
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);

    $bytes /= pow(1024, $pow);

    return round($bytes, $precision) . ' ' . $units[$pow];
}
