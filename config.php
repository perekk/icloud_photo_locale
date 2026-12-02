<?php
// Configuration can be overridden with PHOTO_ROOT=/absolute/path.
$configuredRoot = getenv('PHOTO_ROOT') ?: '~/foto';
if (str_starts_with($configuredRoot, '~/')) {
    $home = getenv('HOME') ?: (getenv('USERPROFILE') ?: '');
    $configuredRoot = $home !== '' ? $home . substr($configuredRoot, 1) : $configuredRoot;
}

define('PHOTO_ROOT', realpath($configuredRoot) ?: '');

define('PHOTO_EXTENSIONS', [
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'avif', 'bmp', 'tif', 'tiff',
    'mp4', 'mov', 'm4v', 'avi', 'mkv', 'webm', '3gp',
]);

function photo_root_is_ready(): bool
{
    return PHOTO_ROOT !== '' && is_dir(PHOTO_ROOT) && is_readable(PHOTO_ROOT);
}

function photo_mime_type(string $extension): string
{
    return match (strtolower($extension)) {
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'heic' => 'image/heic',
        'heif' => 'image/heif',
        'avif' => 'image/avif',
        'bmp' => 'image/bmp',
        'tif', 'tiff' => 'image/tiff',
        'mp4', 'm4v' => 'video/mp4',
        'mov' => 'video/quicktime',
        'avi' => 'video/x-msvideo',
        'mkv' => 'video/x-matroska',
        'webm' => 'video/webm',
        '3gp' => 'video/3gpp',
        default => 'application/octet-stream',
    };
}

function is_video_extension(string $extension): bool
{
    return in_array(strtolower($extension), ['mp4', 'mov', 'm4v', 'avi', 'mkv', 'webm', '3gp'], true);
}
