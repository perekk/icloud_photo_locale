<?php

declare(strict_types=1);
require_once __DIR__ . '/media_helpers.php';

$requestStarted = hrtime(true);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!photo_root_is_ready()) {
    http_response_code(500);
    echo json_encode(['error' => 'Cartella foto non configurata.']);
    exit;
}
$relative = $_GET['path'] ?? '';
if (!is_string($relative)) {
    http_response_code(400);
    echo json_encode(['error' => 'Percorso non valido.']);
    exit;
}
$photo = resolve_photo_path($relative);
if ($photo === null) {
    http_response_code(404);
    echo json_encode(['error' => 'File non trovato o percorso non valido.']);
    exit;
}

$path = $photo['path'];
$modifiedTimestamp = @filemtime($path);
$createdTimestamp = @filectime($path);
$metadata = [];
$exifMs = 0.0;
$configuredBinary = getenv('EXIFTOOL_BIN');
$candidates = $configuredBinary ? [$configuredBinary] : ['/usr/local/bin/exiftool', '/usr/bin/exiftool', 'exiftool'];
$binary = null;
foreach ($candidates as $candidate) {
    if ($candidate !== '' && (str_contains($candidate, DIRECTORY_SEPARATOR) ? is_executable($candidate) : $candidate === 'exiftool')) {
        $binary = $candidate;
        break;
    }
}
if ($binary !== null && function_exists('proc_open')) {
    $exifStarted = hrtime(true);
    $arguments = [$binary, '-json', '-n', '-DateTimeOriginal', '-CreateDate', '-MediaCreateDate', '-TrackCreateDate', '-FileCreateDate', '-FileModifyDate', '-Make', '-Model', '-CameraModelName', '-LensModel', '-FNumber', '-ExposureTime', '-ISO', '-FocalLength', '-ImageWidth', '-ImageHeight', '-GPSLatitude', '-GPSLongitude', $path];
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'a']];
    $process = @proc_open($arguments, $descriptors, $pipes);
    if (is_resource($process)) {
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $exitCode = proc_close($process);
        if ($exitCode === 0 && is_string($output)) {
            $decoded = json_decode($output, true);
            if (isset($decoded[0]) && is_array($decoded[0])) $metadata = $decoded[0];
        }
    }
    $exifMs = (hrtime(true) - $exifStarted) / 1e6;
}
$latitude = isset($metadata['GPSLatitude']) && is_numeric($metadata['GPSLatitude']) ? (float) $metadata['GPSLatitude'] : null;
$longitude = isset($metadata['GPSLongitude']) && is_numeric($metadata['GPSLongitude']) ? (float) $metadata['GPSLongitude'] : null;
$hasLocation = $latitude !== null && $longitude !== null && $latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180;
$make = trim((string) ($metadata['Make'] ?? ''));
$model = trim((string) ($metadata['Model'] ?? $metadata['CameraModelName'] ?? ''));
$camera = trim(implode(' ', array_filter([$make, $model], static fn(string $part): bool => $part !== '')));
$result = [
    'name' => basename($path),
    'size' => @filesize($path),
    'modified' => $metadata['FileModifyDate'] ?? ($modifiedTimestamp === false ? null : date(DATE_ATOM, $modifiedTimestamp)),
    'created' => $metadata['FileCreateDate'] ?? ($createdTimestamp === false ? null : date(DATE_ATOM, $createdTimestamp)),
    'captured' => $metadata['DateTimeOriginal'] ?? $metadata['CreateDate'] ?? $metadata['MediaCreateDate'] ?? $metadata['TrackCreateDate'] ?? null,
    'camera' => $camera !== '' ? $camera : null,
    'make' => $make !== '' ? $make : null,
    'model' => $model !== '' ? $model : null,
    'lens' => $metadata['LensModel'] ?? null,
    'dimensions' => isset($metadata['ImageWidth'], $metadata['ImageHeight']) ? (int) $metadata['ImageWidth'] . ' × ' . (int) $metadata['ImageHeight'] . ' px' : null,
    'aperture' => isset($metadata['FNumber']) && is_numeric($metadata['FNumber']) ? 'ƒ/' . $metadata['FNumber'] : null,
    'exposure' => $metadata['ExposureTime'] ?? null,
    'iso' => isset($metadata['ISO']) ? 'ISO ' . $metadata['ISO'] : null,
    'focalLength' => isset($metadata['FocalLength']) ? $metadata['FocalLength'] . ' mm' : null,
    'latitude' => $hasLocation ? $latitude : null,
    'longitude' => $hasLocation ? $longitude : null,
    'metadataAvailable' => $binary !== null,
];
$totalMs = (hrtime(true) - $requestStarted) / 1e6;
header(sprintf('Server-Timing: exif;dur=%.1f, total;dur=%.1f', $exifMs, $totalMs));
if (getenv('PHOTO_PERF_LOG') === '1') error_log(sprintf('[photo-perf] metadata exif=%s exif=%.1fms total=%.1fms file=%s', $binary === null ? 'unavailable' : 'available', $exifMs, $totalMs, basename($path)));
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
