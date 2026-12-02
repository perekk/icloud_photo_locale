<?php

declare(strict_types=1);
require_once __DIR__ . '/media_helpers.php';

if (!photo_root_is_ready()) {
    http_response_code(500);
    exit('Cartella foto non configurata.');
}

$relative = $_GET['path'] ?? '';
if (!is_string($relative)) {
    http_response_code(400);
    exit('Percorso non valido.');
}

$photo = resolve_photo_path($relative);
if ($photo === null) {
    http_response_code(404);
    exit('File non trovato o percorso non valido.');
}

if (!in_array($photo['extension'], ['heic', 'heif'], true)) {
    http_response_code(415);
    exit('Anteprima disponibile solo per file HEIC/HEIF.');
}

$sourcePath = $photo['path'];
$cacheDirectory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
    . DIRECTORY_SEPARATOR . 'icloud-photo-locale-' . hash('sha256', PHOTO_ROOT);
if (!is_dir($cacheDirectory) && !@mkdir($cacheDirectory, 0700, true) && !is_dir($cacheDirectory)) {
    http_response_code(500);
    exit('Impossibile creare la cache delle anteprime.');
}
@chmod($cacheDirectory, 0700);

$cacheKey = hash('sha256', $sourcePath . '|' . (string) filemtime($sourcePath) . '|' . (string) filesize($sourcePath));
$cachedPath = $cacheDirectory . DIRECTORY_SEPARATOR . $cacheKey . '.jpg';

if (!is_file($cachedPath)) {
    $configuredBinary = getenv('HEIC_CONVERT_BIN');
    $candidates = $configuredBinary ? [$configuredBinary] : [
        '/usr/local/bin/magick',
        '/usr/bin/magick',
        '/usr/local/bin/convert',
        '/usr/bin/convert',
        'magick',
        'convert',
    ];
    $binary = null;
    foreach ($candidates as $candidate) {
        if ($candidate !== '' && (str_contains($candidate, DIRECTORY_SEPARATOR) ? is_executable($candidate) : $candidate === 'magick' || $candidate === 'convert')) {
            $binary = $candidate;
            break;
        }
    }

    if ($binary === null || !function_exists('proc_open')) {
        http_response_code(503);
        exit('Per le anteprime HEIC installa ImageMagick con supporto HEIC oppure imposta HEIC_CONVERT_BIN.');
    }

    $temporaryPath = tempnam($cacheDirectory, '.preview-');
    if ($temporaryPath === false) {
        http_response_code(500);
        exit('Impossibile preparare la cache delle anteprime.');
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', '/dev/null', 'a'],
        2 => ['file', '/dev/null', 'a'],
    ];
    $process = @proc_open(
        [$binary, $sourcePath . '[0]', '-auto-orient', '-thumbnail', '1600x1600>', '-quality', '84', 'jpeg:' . $temporaryPath],
        $descriptors,
        $pipes
    );
    if (is_resource($process)) {
        fclose($pipes[0]);
        $exitCode = proc_close($process);
    } else {
        $exitCode = 1;
    }

    if ($exitCode !== 0 || !is_file($temporaryPath) || filesize($temporaryPath) === 0) {
        @unlink($temporaryPath);
        http_response_code(415);
        exit('Conversione HEIC non riuscita: verifica il supporto HEIC di ImageMagick.');
    }

    @chmod($temporaryPath, 0600);
    if (!@rename($temporaryPath, $cachedPath)) {
        @unlink($temporaryPath);
        if (!is_file($cachedPath)) {
            http_response_code(500);
            exit('Impossibile salvare l’anteprima.');
        }
    }
}

header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Content-Length: ' . (string) filesize($cachedPath));
readfile($cachedPath);
