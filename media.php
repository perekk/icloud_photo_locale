<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (!photo_root_is_ready()) {
    http_response_code(500);
    exit('Cartella foto non configurata.');
}

$relative = $_GET['path'] ?? '';
if (!is_string($relative) || $relative === '' || str_contains($relative, "\0")) {
    http_response_code(400);
    exit('Percorso non valido.');
}
$relative = str_replace('\\', '/', $relative);
if (str_starts_with($relative, '/') || preg_match('~(^|/)\.\.?(/|$)~', $relative)) {
    http_response_code(400);
    exit('Percorso non valido.');
}
$extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
if (!in_array($extension, PHOTO_EXTENSIONS, true)) {
    http_response_code(403);
    exit('Tipo di file non consentito.');
}

$path = realpath(PHOTO_ROOT . DIRECTORY_SEPARATOR . $relative);
$rootPrefix = rtrim(PHOTO_ROOT, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
if ($path === false || !str_starts_with($path, $rootPrefix) || !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('File non trovato.');
}

$size = filesize($path);
$start = 0;
$end = $size - 1;
$status = 200;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $range)) {
    if ($range[1] === '' && $range[2] === '') {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    if ($range[1] === '') {
        $suffix = (int) $range[2];
        $start = max(0, $size - $suffix);
    } else {
        $start = (int) $range[1];
        if ($range[2] !== '') {
            $end = min($end, (int) $range[2]);
        }
    }
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    $status = 206;
}

http_response_code($status);
header('Content-Type: ' . photo_mime_type($extension));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . str_replace('"', '', basename($path)) . '"');
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=3600');
header('Content-Length: ' . ($end - $start + 1));
if ($status === 206) {
    header("Content-Range: bytes $start-$end/$size");
}

$handle = fopen($path, 'rb');
if ($handle !== false) {
    fseek($handle, $start);
    $remaining = $end - $start + 1;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, min(8192, $remaining));
        if ($chunk === false || $chunk === '') {
            break;
        }
        echo $chunk;
        $remaining -= strlen($chunk);
    }
    fclose($handle);
}
