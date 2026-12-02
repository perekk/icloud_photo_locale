<?php

declare(strict_types=1);
require_once __DIR__ . '/media_catalog.php';

$requestStarted = hrtime(true);
$catalogStarted = $requestStarted;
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
$limit = min(1000, max(1, $limit === false || $limit === null ? 60 : $limit));
$month = $_GET['month'] ?? null;
$around = $_GET['around'] ?? null;
if ($month !== null && (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month))) {
    http_response_code(400);
    echo json_encode(['error' => 'Mese non valido.']);
    exit;
}
if ($around !== null && (!is_string($around) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $around))) {
    http_response_code(400);
    echo json_encode(['error' => 'Mese non valido.']);
    exit;
}

try {
    $allItems = photo_catalog();
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => $exception->getMessage()]);
    exit;
}
$catalogMs = (hrtime(true) - $catalogStarted) / 1e6;

$yearMonths = [];
foreach ($allItems as $item) {
    $year = substr($item['date'], 0, 4);
    $monthKey = substr($item['date'], 0, 7);
    $yearMonths[$year][$monthKey] = true;
}

$items = $month === null
    ? $allItems
    : array_values(array_filter($allItems, static fn(array $item): bool => str_starts_with($item['date'], $month)));
$total = count($items);
$startOffset = $offset;
if ($around !== null) {
    $anchorOffset = null;
    foreach ($allItems as $index => $item) {
        if (str_starts_with($item['date'], $around)) {
            $anchorOffset = $index;
            break;
        }
    }
    if ($anchorOffset === null) {
        $startOffset = 0;
        $slice = [];
    } else {
        $startOffset = max(0, $anchorOffset - intdiv($limit, 2));
        $slice = array_slice($allItems, $startOffset, $limit);
    }
} else {
    $slice = array_slice($items, $startOffset, $limit);
}
$payload = json_encode([
    'items' => $slice,
    'total' => $total,
    'startOffset' => $startOffset,
    'nextOffset' => $startOffset + count($slice),
    'hasMore' => $startOffset + count($slice) < $total,
    'hasNewer' => $startOffset > 0,
    'yearMonths' => $month === null ? $yearMonths : null,
], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
$totalMs = (hrtime(true) - $requestStarted) / 1e6;
header(sprintf('Server-Timing: catalog;dur=%.1f, response;dur=%.1f', $catalogMs, $totalMs));
if (getenv('PHOTO_PERF_LOG') === '1') {
    error_log(sprintf('[photo-perf] api month=%s around=%s offset=%d count=%d total=%d catalog=%.1fms total=%.1fms', $month ?? 'all', $around ?? '-', $startOffset, count($slice), $total, $catalogMs, $totalMs));
}
echo $payload;
