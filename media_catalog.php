<?php

declare(strict_types=1);
require_once __DIR__ . '/config.php';

function photo_cache_directory(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . '.photo-cache';
}

function photo_catalog(int $ttl = 300000000): array
{
    $directory = photo_cache_directory();
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Impossibile creare la cache locale. Verifica i permessi della directory dell’applicazione.');
    }
    @chmod($directory, 0700);
    $catalogPath = $directory . DIRECTORY_SEPARATOR . 'catalog.json';
    $lockPath = $directory . DIRECTORY_SEPARATOR . 'catalog.lock';
    $lock = @fopen($lockPath, 'c');
    if ($lock !== false) {
        @chmod($lockPath, 0600);
        flock($lock, LOCK_EX);
    }

    try {
        $cached = is_file($catalogPath) ? json_decode((string) @file_get_contents($catalogPath), true) : null;
        if (is_array($cached)
            && isset($cached['generatedAt'], $cached['root'], $cached['items'], $cached['pairingVersion'])
            && $cached['pairingVersion'] === 2
            && $cached['root'] === PHOTO_ROOT
            && is_array($cached['items'])
            && (time() - (int) $cached['generatedAt']) < $ttl
        ) {
            return $cached['items'];
        }

        $items = [];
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
            $items[] = [
                'path' => $relative,
                'date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
                'name' => $file->getFilename(),
                'timestamp' => $file->getMTime(),
                'type' => is_video_extension($extension) ? 'video' : 'image',
                'extension' => $extension,
                'mime' => photo_mime_type($extension),
            ];
        }

        usort($items, static function (array $a, array $b): int {
            return strcmp($b['date'], $a['date'])
                ?: ($b['timestamp'] <=> $a['timestamp'])
                ?: strnatcasecmp($b['name'], $a['name']);
        });

        // Index MOVs by their paired still-image stem and directory. Preserve
        // the original exact-stem / trailing _HEVC pairing, and also accept
        // names such as IMG_1155_HEVC-4287796.MOV paired with IMG_1155.HEIC.
        $videoIndex = [];
        foreach ($items as $index => $item) {
            if ($item['extension'] !== 'mov') {
                continue;
            }
            $directoryName = strtolower(dirname($item['path']));
            $stem = strtolower(pathinfo($item['name'], PATHINFO_FILENAME));
            $originalPairStem = preg_replace('/_hevc$/', '', $stem);
            $originalKey = $directoryName . '/' . $originalPairStem;
            $videoIndex[$originalKey] ??= $index;

            if (preg_match('/^img_(\d{3,})_.+$/i', pathinfo($item['name'], PATHINFO_FILENAME), $match)) {
                $imageKey = $directoryName . '/img_' . $match[1];
                $videoIndex[$imageKey] ??= $index;
            }
        }

        $pairedVideos = [];
        foreach ($items as $index => &$item) {
            $item['url'] = 'media.php?path=' . rawurlencode($item['path']);
            $item['fullUrl'] = $item['url'];
            if (in_array($item['extension'], ['heic', 'heif'], true)) {
                $item['previewUrl'] = 'thumbnail.php?path=' . rawurlencode($item['path']);
                $key = strtolower(dirname($item['path'])) . '/' . strtolower(pathinfo($item['name'], PATHINFO_FILENAME));
                if (isset($videoIndex[$key])) {
                    $videoIndexForImage = $videoIndex[$key];
                    $item['liveVideoUrl'] = $items[$videoIndexForImage]['url'];
                    $pairedVideos[$videoIndexForImage] = true;
                }
            } elseif ($item['type'] === 'video') {
                $item['previewUrl'] = 'thumbnail.php?path=' . rawurlencode($item['path']);
            }
        }
        unset($item);
        $items = array_values(array_filter($items, static fn(array $item, int $index): bool => !isset($pairedVideos[$index]), ARRAY_FILTER_USE_BOTH));

        $encoded = json_encode(['generatedAt' => time(), 'root' => PHOTO_ROOT, 'pairingVersion' => 2, 'items' => $items], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if (is_string($encoded)) {
            $temporary = tempnam($directory, '.catalog-');
            if ($temporary !== false) {
                file_put_contents($temporary, $encoded, LOCK_EX);
                @chmod($temporary, 0600);
                @rename($temporary, $catalogPath);
            }
        }
        return $items;
    } finally {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
