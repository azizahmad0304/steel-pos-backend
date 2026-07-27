<?php

header('Content-Type: text/plain');

echo "=== Steel POS Debug ===\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

echo "vendor/autoload.php: " . (file_exists(__DIR__ . '/vendor/autoload.php') ? 'OK' : 'MISSING') . "\n";
echo ".env: " . (file_exists(__DIR__ . '/.env') ? 'OK' : 'MISSING') . "\n";
echo "storage/: " . (is_dir(__DIR__ . '/storage') ? 'OK' : 'MISSING') . "\n";
echo "storage writable: " . (is_writable(__DIR__ . '/storage') ? 'YES' : 'NO') . "\n";

echo "\nDB Test: ";
try {
    $pdo = new PDO('mysql:host=sql300.byethost8.com;port=3306;dbname=b8_42420619_steel_pos', 'b8_42420619', 'P@kistan2000', [PDO::ATTR_TIMEOUT => 5]);
    echo "CONNECTED\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . count($tables) . " - " . implode(', ', $tables) . "\n";
} catch (PDOException $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}
