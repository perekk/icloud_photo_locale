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
$limit = min(1000, max(1, $limit === false || $limit === null ? 30 : $limit));
$month = $_GET['month'] ?? null;
if ($month !== null && (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month))) {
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
$payload = json_encode([
    'items' => array_slice($items, $offset, $limit),
    'total' => $total,
    'nextOffset' => min($offset + $limit, $total),
    'hasMore' => $offset + $limit < $total,
    'yearMonths' => $month === null ? $yearMonths : null,
], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
$totalMs = (hrtime(true) - $requestStarted) / 1e6;
header(sprintf('Server-Timing: catalog;dur=%.1f, response;dur=%.1f', $catalogMs, $totalMs));
if (getenv('PHOTO_PERF_LOG') === '1') {
    error_log(sprintf('[photo-perf] api month=%s offset=%d count=%d total=%d catalog=%.1fms total=%.1fms', $month ?? 'all', $offset, min($limit, max(0, $total - $offset)), $total, $catalogMs, $totalMs));
}
echo $payload;
