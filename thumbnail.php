<?php

declare(strict_types=1);
require_once __DIR__ . '/media_helpers.php';
require_once __DIR__ . '/media_catalog.php';

$requestStarted = hrtime(true);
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
$isVideo = is_video_extension($extension);
if (!$isHeic && !$isVideo) {
    http_response_code(415);
    exit('Anteprima non supportata per questo tipo di file.');
}

$sourcePath = $photo['path'];
$directory = photo_cache_directory() . DIRECTORY_SEPARATOR . 'thumbnails';
if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
    http_response_code(500);
    exit('Impossibile creare la cache delle anteprime. Verifica i permessi della directory dell’applicazione.');
}
@chmod($directory, 0700);
$cacheKey = hash('sha256', $sourcePath . '|' . (string) filemtime($sourcePath) . '|' . (string) filesize($sourcePath));
$cachedPath = $directory . DIRECTORY_SEPARATOR . $cacheKey . '.jpg';
$cacheHitAtStart = is_file($cachedPath);
$conversionMs = 0.0;
$lock = @fopen($cachedPath . '.lock', 'c');
if (is_resource($lock)) {
    flock($lock, LOCK_EX);
}

try {
    if (!is_file($cachedPath)) {
        $conversionStarted = hrtime(true);
        $temporaryBase = tempnam($directory, '.preview-');
        if ($temporaryBase === false) {
            http_response_code(500);
            exit('Impossibile preparare la cache delle anteprime.');
        }
        @unlink($temporaryBase);
        $temporaryPath = $temporaryBase . '.jpg';
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', '/dev/null', 'a'],
            2 => ['file', '/dev/null', 'a'],
        ];
        $process = false;

        if ($isHeic) {
            $configuredBinary = getenv('HEIC_CONVERT_BIN');
            $binaries = $configuredBinary ? [$configuredBinary] : ['/usr/local/bin/magick', '/usr/bin/magick', '/usr/local/bin/convert', '/usr/bin/convert'];
            foreach ($binaries as $binary) {
                if ($binary !== '' && is_executable($binary)) {
                    $process = @proc_open([$binary, $sourcePath . '[0]', '-auto-orient', '-thumbnail', '1600x1600>', '-quality', '82', 'jpeg:' . $temporaryPath], $descriptors, $pipes);
                    break;
                }
            }
        } else {
            $configuredBinary = getenv('FFMPEG_BIN');
            $binaries = $configuredBinary ? [$configuredBinary] : ['/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg'];
            foreach ($binaries as $binary) {
                if ($binary !== '' && is_executable($binary)) {
                    $process = @proc_open([$binary, '-v', 'error', '-threads', '1', '-ss', '0', '-i', $sourcePath, '-frames:v', '1', '-vf', 'scale=640:640:force_original_aspect_ratio=decrease', '-c:v', 'mjpeg', '-q:v', '5', '-y', $temporaryPath], $descriptors, $pipes);
                    break;
                }
            }
        }

        if (is_resource($process)) {
            fclose($pipes[0]);
            $exitCode = null;
            while (true) {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    $exitCode = $status['exitcode'];
                    break;
                }
                if (connection_aborted() || connection_status() !== CONNECTION_NORMAL) {
                    proc_terminate($process);
                    usleep(100000);
                    $status = proc_get_status($process);
                    if ($status['running']) {
                        proc_terminate($process, 9);
                    }
                    proc_close($process);
                    @unlink($temporaryPath);
                    exit;
                }
                usleep(100000);
            }
            proc_close($process);
            if (!is_int($exitCode) || $exitCode < 0) {
                $exitCode = 1;
            }
        } else {
            $exitCode = 1;
        }
        $conversionMs = (hrtime(true) - $conversionStarted) / 1e6;

        if ($exitCode !== 0 || !is_file($temporaryPath) || filesize($temporaryPath) === 0) {
            @unlink($temporaryPath);
            http_response_code(503);
            exit($isHeic ? 'Conversione HEIC non riuscita: verifica il supporto HEIC di ImageMagick.' : 'Anteprima video non disponibile: installa ffmpeg e verifica il codec.');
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

    $totalMs = (hrtime(true) - $requestStarted) / 1e6;
    header('Content-Type: image/jpeg');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=86400');
    header(sprintf('Server-Timing: cache;desc="%s", convert;dur=%.1f, total;dur=%.1f', $cacheHitAtStart ? 'HIT' : 'MISS', $conversionMs, $totalMs));
    if (getenv('PHOTO_PERF_LOG') === '1') {
        error_log(sprintf('[photo-perf] thumbnail type=%s cache=%s convert=%.1fms total=%.1fms file=%s', $isHeic ? 'heic' : 'video', $cacheHitAtStart ? 'HIT' : 'MISS', $conversionMs, $totalMs, basename($sourcePath)));
    }
    header('Content-Length: ' . (string) filesize($cachedPath));
    readfile($cachedPath);
} finally {
    if (is_resource($lock)) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
