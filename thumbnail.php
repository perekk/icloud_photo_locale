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

$extension = $photo['extension'];
$isHeic = in_array($extension, ['heic', 'heif'], true);
$isVideo = in_array($extension, ['mp4', 'mov', 'm4v', 'avi', 'mkv', 'webm', '3gp'], true);
if (!$isHeic && !$isVideo) {
    http_response_code(415);
    exit('Anteprima non supportata per questo tipo di file.');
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
    $process = false;

    if ($isHeic) {
        $configuredBinary = getenv('HEIC_CONVERT_BIN');
        $candidates = $configuredBinary ? [$configuredBinary] : ['/usr/local/bin/magick', '/usr/bin/magick', '/usr/local/bin/convert', '/usr/bin/convert'];
        foreach ($candidates as $binary) {
            if ($binary !== '' && is_executable($binary)) {
                $process = @proc_open(
                    [$binary, $sourcePath . '[0]', '-auto-orient', '-thumbnail', '4096x4096>', '-quality', '90', 'jpeg:' . $temporaryPath],
                    $descriptors,
                    $pipes
                );
                break;
            }
        }
    } else {
        $configuredBinary = getenv('FFMPEG_BIN');
        $candidates = $configuredBinary ? [$configuredBinary] : ['/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg'];
        foreach ($candidates as $binary) {
            if ($binary !== '' && is_executable($binary)) {
                $process = @proc_open(
                    [$binary, '-v', 'error', '-ss', '0', '-i', $sourcePath, '-frames:v', '1', '-vf', 'scale=1600:1600:force_original_aspect_ratio=decrease', '-q:v', '3', '-y', $temporaryPath],
                    $descriptors,
                    $pipes
                );
                break;
            }
        }
    }

    if (is_resource($process)) {
        fclose($pipes[0]);
        $exitCode = proc_close($process);
    } else {
        $exitCode = 1;
    }

    if ($exitCode !== 0 || !is_file($temporaryPath) || filesize($temporaryPath) === 0) {
        @unlink($temporaryPath);
        http_response_code(503);
        exit($isHeic
            ? 'Conversione HEIC non riuscita: verifica il supporto HEIC di ImageMagick.'
            : 'Anteprima video non disponibile: installa ffmpeg e verifica il supporto del codec.');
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
