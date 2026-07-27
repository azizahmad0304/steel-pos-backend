<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
    $_SERVER['REQUEST_METHOD'] = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
}

$dirs = [
    __DIR__ . '/bootstrap/cache',
    __DIR__ . '/storage',
    __DIR__ . '/storage/app',
    __DIR__ . '/storage/app/public',
    __DIR__ . '/storage/framework',
    __DIR__ . '/storage/framework/cache',
    __DIR__ . '/storage/framework/cache/data',
    __DIR__ . '/storage/framework/sessions',
    __DIR__ . '/storage/framework/views',
    __DIR__ . '/storage/logs',
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    @chmod($dir, 0777);
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = $_SERVER['QUERY_STRING'] ?? '';

if (strpos($uri, '/api/') === 0 || $uri === '/api') {
    define('LARAVEL_START', microtime(true));
    if (file_exists(__DIR__ . '/storage/framework/maintenance.php')) {
        require __DIR__ . '/storage/framework/maintenance.php';
    }
    require __DIR__ . '/vendor/autoload.php';

    $laravelApp = require __DIR__ . '/bootstrap/app.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $hasMethod = isset($_GET['_method']);

    if ($hasMethod && $method === 'GET') {
        $overrideMethod = strtoupper($_GET['_method']);
        $body = $_GET['body'] ?? '{}';
        $inputData = json_decode($body, true) ?: [];

        $serverVars = $_SERVER;
        $serverVars['REQUEST_METHOD'] = $overrideMethod;
        $serverVars['CONTENT_TYPE'] = 'application/json';
        $serverVars['CONTENT_LENGTH'] = strlen($body);

        $cleanUri = strtok($_SERVER['REQUEST_URI'], '?');

        @file_put_contents(__DIR__ . '/storage/logs/debug.log',
            date('Y-m-d H:i:s') . " OVERRIDE: $overrideMethod $cleanUri input=" . json_encode($inputData) . "\n",
            FILE_APPEND);

        $request = Illuminate\Http\Request::create(
            $cleanUri,
            $overrideMethod,
            $inputData,
            [],
            [],
            $serverVars,
            $body
        );

        $laravelApp->handleRequest($request);
    } else {
        @file_put_contents(__DIR__ . '/storage/logs/debug.log',
            date('Y-m-d H:i:s') . " NORMAL: $method " . $_SERVER['REQUEST_URI'] . "\n",
            FILE_APPEND);

        $laravelApp->handleRequest(Illuminate\Http\Request::capture());
    }
    exit;
}

$staticFile = __DIR__ . $uri;
if ($uri !== '/' && file_exists($staticFile) && is_file($staticFile)) {
    $mimeTypes = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
    ];
    $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
    if (isset($mimeTypes[$ext])) {
        header('Content-Type: ' . $mimeTypes[$ext]);
        readfile($staticFile);
        exit;
    }
}

header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__ . '/index.html');
