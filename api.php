<?php

declare(strict_types=1);
require_once __DIR__ . '/media_catalog.php';

$requestStarted = hrtime(true);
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
$monthPattern = '/^\d{4}-(0[1-9]|1[0-2])$/';
if (($month !== null && (!is_string($month) || !preg_match($monthPattern, $month)))
    || ($around !== null && (!is_string($around) || !preg_match($monthPattern, $around)))) {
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

$yearMonths = [];
foreach ($allItems as $item) {
    $year = substr($item['date'], 0, 4);
    $monthKey = substr($item['date'], 0, 7);
    $yearMonths[$year][$monthKey] = true;
}

$startOffset = $offset;
if ($around !== null) {
    $anchorOffset = null;
    foreach ($allItems as $index => $item) {
        if (str_starts_with($item['date'], $around)) {
            $anchorOffset = $index;
            break;
        }
    }
    $total = count($allItems);
    if ($anchorOffset === null) {
        $startOffset = 0;
        $items = [];
    } else {
        // Catalog order is newest first. Put the start of the selected month
        // inside the returned page so the client can scroll exactly to it.
        $startOffset = max(0, $anchorOffset - intdiv($limit, 3));
        $items = array_slice($allItems, $startOffset, $limit);
    }
} else {
    $filteredItems = $month === null
        ? $allItems
        : array_values(array_filter($allItems, static fn(array $item): bool => str_starts_with($item['date'], $month)));
    $total = count($filteredItems);
    $items = array_slice($filteredItems, $startOffset, $limit);
}

$nextOffset = $startOffset + count($items);
$payload = json_encode([
    'items' => $items,
    'total' => $total,
    'startOffset' => $startOffset,
    'nextOffset' => $nextOffset,
    'hasMore' => $nextOffset < $total,
    'hasNewer' => $startOffset > 0,
    'yearMonths' => $month === null ? $yearMonths : null,
], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
$totalMs = (hrtime(true) - $requestStarted) / 1e6;
header(sprintf('Server-Timing: total;dur=%.1f', $totalMs));
if (getenv('PHOTO_PERF_LOG') === '1') {
    error_log(sprintf('[photo-perf] api month=%s around=%s offset=%d count=%d total=%d total=%.1fms', $month ?? '-', $around ?? '-', $startOffset, count($items), $total, $totalMs));
}
echo $payload;
