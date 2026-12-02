<?php

declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!photo_root_is_ready()) {
    http_response_code(500);
    echo json_encode(['error' => 'Cartella foto non trovata o non leggibile. Configura PHOTO_ROOT.']);
    exit;
}

$offset = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT);
$limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
$offset = max(0, $offset === false || $offset === null ? 0 : $offset);
$limit = min(100, max(1, $limit === false || $limit === null ? 50 : $limit));
$items = [];
$imageIndex = [];
$videoIndex = [];
$pairedVideoIndexes = [];

try {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(PHOTO_ROOT, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile() || !$file->isReadable()) {
            continue;
        }
        $extension = strtolower($file->getExtension());
        if (!in_array($extension, PHOTO_EXTENSIONS, true)) {
            continue;
        }

        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen(PHOTO_ROOT) + 1));
        if (!preg_match('~^(\d{4})/(\d{2})/(\d{2})/~', $relative, $matches)) {
            continue;
        }
        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        if (!checkdate($month, $day, $year)) {
            continue;
        }

        $url = 'media.php?path=' . rawurlencode($relative);
        $item = [
            'path' => $relative,
            'date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
            'name' => $file->getFilename(),
            'timestamp' => $file->getMTime(),
            'type' => is_video_extension($extension) ? 'video' : 'image',
            'extension' => $extension,
            'mime' => photo_mime_type($extension),
            'url' => $url,
            'fullUrl' => $url,
        ];
        $index = count($items);
        $items[] = $item;

        $directory = strtolower(dirname($relative));
        $stem = strtolower(pathinfo($file->getFilename(), PATHINFO_FILENAME));
        if (in_array($extension, ['heic', 'heif'], true)) {
            $imageIndex[$directory . '/' . $stem] = $index;
        } elseif ($extension === 'mov') {
            // iPhone Live Photo video companions commonly use the _HEVC suffix.
            $videoStem = preg_replace('/_hevc$/i', '', $stem);
            $videoIndex[$directory . '/' . $videoStem] = $index;
        }
    }
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => 'Impossibile leggere la cartella foto.']);
    exit;
}

foreach ($items as $index => &$item) {
    if (in_array($item['extension'], ['heic', 'heif'], true)) {
        $item['previewUrl'] = 'thumbnail.php?path=' . rawurlencode($item['path']);
        $key = strtolower(dirname($item['path'])) . '/' . strtolower(pathinfo($item['name'], PATHINFO_FILENAME));
        if (isset($videoIndex[$key])) {
            $videoIndexForImage = $videoIndex[$key];
            $item['liveVideoUrl'] = $items[$videoIndexForImage]['url'];
            $item['liveVideoName'] = $items[$videoIndexForImage]['name'];
            $pairedVideoIndexes[$videoIndexForImage] = true;
        }
    } elseif ($item['type'] === 'video') {
        $item['previewUrl'] = 'thumbnail.php?path=' . rawurlencode($item['path']);
    }
}
unset($item);

$items = array_values(array_filter($items, static fn(array $item, int $index): bool => !isset($pairedVideoIndexes[$index]), ARRAY_FILTER_USE_BOTH));
usort($items, static function (array $a, array $b): int {
    return strcmp($b['date'], $a['date'])
        ?: ($b['timestamp'] <=> $a['timestamp'])
        ?: strnatcasecmp($b['name'], $a['name']);
});
$total = count($items);
echo json_encode([
    'items' => array_slice($items, $offset, $limit),
    'total' => $total,
    'nextOffset' => min($offset + $limit, $total),
    'hasMore' => $offset + $limit < $total,
], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
