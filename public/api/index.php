<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$apiPosition = strrpos($path, '/api/');
if ($apiPosition !== false) {
    $_SERVER['REQUEST_URI'] = substr($path, $apiPosition);
}

require __DIR__ . '/../api.php';
