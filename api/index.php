<?php

// Tangani preflight OPTIONS di entrypoint Vercel; request non-OPTIONS ditangani HandleCors Laravel
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    $allowedOrigins = array_filter(array_map(
        'trim',
        explode(',', getenv('CORS_ALLOWED_ORIGINS') ?: 'https://stockplus-xi.vercel.app,http://localhost:5173')
    ));
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if ($origin && in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
    }

    http_response_code(204);
    exit;
}

// Pastikan Laravel/Symfony tidak menganggap '/api' sebagai subfolder base URL
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Entrypoint Vercel serverless -> forward ke public/index.php Laravel
require __DIR__ . '/../public/index.php';
