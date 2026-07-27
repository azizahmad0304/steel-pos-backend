<?php

header('Content-Type: text/plain');
header('Access-Control-Allow-Origin: *');

echo "=== Steel POS Backend Debug ===\n\n";

echo "PHP Version: " . PHP_VERSION . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";

// Check if vendor/autoload exists
$autoload = __DIR__ . '/vendor/autoload.php';
echo "\nvendor/autoload.php: " . (file_exists($autoload) ? 'EXISTS' : 'MISSING') . "\n";

// Check .env
$env = __DIR__ . '/.env';
echo ".env: " . (file_exists($env) ? 'EXISTS' : 'MISSING') . "\n";

if (file_exists($env)) {
    $envContent = file_get_contents($env);
    // Show only key names, not values
    preg_match_all('/^([A-Z_]+)=/m', $envContent, $matches);
    echo ".env keys: " . implode(', ', $matches[1]) . "\n";
}

// Check storage permissions
$storageDir = __DIR__ . '/storage';
echo "\nstorage/ dir: " . (is_dir($storageDir) ? 'EXISTS' : 'MISSING') . "\n";
if (is_dir($storageDir)) {
    echo "storage/ writable: " . (is_writable($storageDir) ? 'YES' : 'NO') . "\n";
    $frameworkDir = $storageDir . '/framework';
    if (is_dir($frameworkDir)) {
        echo "storage/framework/ writable: " . (is_writable($frameworkDir) ? 'YES' : 'NO') . "\n";
        $cacheDir = $frameworkDir . '/cache';
        $sessionsDir = $frameworkDir . '/sessions';
        if (is_dir($cacheDir)) echo "storage/framework/cache/ writable: " . (is_writable($cacheDir) ? 'YES' : 'NO') . "\n";
        if (is_dir($sessionsDir)) echo "storage/framework/sessions/ writable: " . (is_writable($sessionsDir) ? 'YES' : 'NO') . "\n";
    }
}

// Check database connection
echo "\n--- Database Test ---\n";
try {
    $dsn = 'mysql:host=sql300.byethost8.com;port=3306;dbname=b8_42420619_steel_pos';
    $pdo = new PDO($dsn, 'b8_42420619', 'P@kistan2000', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    echo "Database: CONNECTED\n";
    
    // Count tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . count($tables) . "\n";
    echo "Table list: " . implode(', ', $tables) . "\n";
} catch (PDOException $e) {
    echo "Database: FAILED - " . $e->getMessage() . "\n";
}

// Try Laravel bootstrap
echo "\n--- Laravel Test ---\n";
try {
    require $autoload;
    $app = require __DIR__ . '/bootstrap/app.php';
    echo "Laravel: BOOTSTRAPPED OK\n";
} catch (Throwable $e) {
    echo "Laravel: FAILED - " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
