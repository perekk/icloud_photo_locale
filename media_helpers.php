<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/** Resolve a request path to a readable media file contained in PHOTO_ROOT. */
function resolve_photo_path(string $relative): ?array
{
    if ($relative === '' || str_contains($relative, "\0")) {
        return null;
    }

    $relative = str_replace('\\', '/', $relative);
    if (str_starts_with($relative, '/') || preg_match('~(^|/)\.\.?(/|$)~', $relative)) {
        return null;
    }

    $path = realpath(PHOTO_ROOT . DIRECTORY_SEPARATOR . $relative);
    $rootPrefix = rtrim(PHOTO_ROOT, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));

    if ($path === false
        || !str_starts_with($path, $rootPrefix)
        || !is_file($path)
        || !is_readable($path)
        || !in_array($extension, PHOTO_EXTENSIONS, true)
    ) {
        return null;
    }

    return ['path' => $path, 'extension' => $extension];
}
