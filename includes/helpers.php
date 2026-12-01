<?php
require_once __DIR__ . '/auth.php';

function pct(int|float $value, int|float $total): int
{
    if ($total <= 0) {
        return 0;
    }
    return (int) round(max(0, min(100, ($value / $total) * 100)));
}

function progress_bar(int|float $value, int|float $total, string $label = 'Progress'): string
{
    $percentage = pct($value, $total);
    return '<div class="progress" role="progressbar" aria-label="' . e($label)
        . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $percentage
        . '"><span class="progress-bar" style="width:' . $percentage . '%"></span></div>';
}

function badge(string $label, string $variant = ''): string
{
    $variant = preg_match('/^[a-z0-9-]+$/i', $variant) ? $variant : '';
    $class = 'badge' . ($variant !== '' ? ' badge-' . $variant : '');
    return '<span class="' . e($class) . '">' . e($label) . '</span>';
}

function is_future(?string $date): bool
{
    $timestamp = $date !== null ? strtotime($date) : false;
    return $timestamp !== false && $timestamp > time();
}

function fmt_dt(?string $date): string
{
    $timestamp = $date !== null ? strtotime($date) : false;
    return $timestamp === false ? '' : gmdate('j M Y, H:i', $timestamp) . ' UTC';
}

function interests_of(array $user): array
{
    $interests = $user['interests'] ?? [];
    if (is_string($interests)) {
        $decoded = json_decode($interests, true);
        $interests = is_array($decoded) ? $decoded : preg_split('/[,;]+/', $interests);
    }
    if (!is_array($interests)) {
        return [];
    }
    return array_values(array_filter(array_map(static fn($interest): string => trim((string) $interest), $interests)));
}

function back_to(string $fallback): string
{
    $fallbackPath = basename((string) (parse_url($fallback, PHP_URL_PATH) ?: 'dashboard.php'));
    $candidate = (string) ($_POST['back'] ?? $fallbackPath);
    $parts = parse_url($candidate);
    if ($parts === false || !empty($parts['scheme']) || !empty($parts['host'])
        || str_starts_with($candidate, '/') || str_starts_with($candidate, '\\')
        || str_contains($candidate, "\r") || str_contains($candidate, "\n")
        || basename((string) ($parts['path'] ?? '')) !== $fallbackPath) {
        return $fallbackPath;
    }
    return $candidate;
}

function back_field(string $fallback): string
{
    return '<input type="hidden" name="back" value="' . e(back_to($fallback)) . '">';
}

function go(string $location): void
{
    $parts = parse_url($location);
    if ($parts === false || !empty($parts['scheme']) || !empty($parts['host'])
        || str_starts_with($location, '//') || str_contains($location, "\r") || str_contains($location, "\n")) {
        $location = 'dashboard.php';
    }
    header('Location: ' . $location);
    exit;
}

function member_stats(string $userId): array
{
    $resources = sb_get('web_resources', [], ['select' => 'id,title,category,type']);
    $doneRows = sb_get('web_resource_progress', ['user_id' => 'eq.' . $userId], [
        'select' => 'resource_id,completed_at',
    ]);
    $regs = sb_get('web_event_registrations', ['user_id' => 'eq.' . $userId], [
        'select' => 'id,event_id,status,created_at',
    ]);
    $events = sb_get('web_events', [], ['select' => 'id,starts_at']);

    $startById = array_column($events, 'starts_at', 'id');
    $resourceIds = array_column($resources, 'id');

    // Only count completions for resources that still exist
    $doneRows = array_values(array_filter($doneRows, fn($r) => in_array($r['resource_id'], $resourceIds, true)));
    $doneIds = array_column($doneRows, 'resource_id');

    $attended = 0;
    $active = 0;
    foreach ($regs as $r) {
        if (($r['status'] ?? '') === 'attended') {
            $attended++;
        }
        if (($r['status'] ?? '') === 'registered' && is_future($startById[$r['event_id'] ?? ''] ?? null)) {
            $active++;
        }
    }

    return [
        'resources'       => $resources,
        'done_ids'        => $doneIds,
        'done_rows'       => $doneRows,
        'resource_total'  => count($resources),
        'resource_done'   => count($doneIds),
        'regs'            => $regs,
        'events_attended' => $attended,
        'events_active'   => $active,
        'events_registered' => count($regs),
        'upcoming_registrations' => $active,
        'resources_completed' => count($doneIds),
        'resources_total' => count($resources),
        'completion_percent' => pct(count($doneIds), count($resources)),
    ];
}

function csv_download(string $filename, array $headers, array $rows): void
{
    if (headers_sent()) {
        throw new RuntimeException('Cannot send CSV after output has started.');
    }
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename)) ?: 'export.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Could not create CSV output.');
    }
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        $cells = is_array($row) ? array_values($row) : [$row];
        foreach ($cells as &$cell) {
            $cell = is_scalar($cell) || $cell === null ? (string) $cell : json_encode($cell);
            if (preg_match('/^[=+@\-\t\r]/', $cell)) {
                $cell = "'" . $cell;
            }
        }
        unset($cell);
        fputcsv($output, $cells);
    }
    fclose($output);
    exit;
}

function save_avatar(array $file, ?string $oldPath = null): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldPath ?? '';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        throw new RuntimeException('Avatar upload failed.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Avatar must be a valid image no larger than 5 MB.');
    }

    $image = @getimagesize($file['tmp_name']);
    $mime = $image['mime'] ?? '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Avatar must be a JPEG, PNG, or WebP image.');
    }

    $directory = __DIR__ . '/../uploads/avatars';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Avatar storage is unavailable.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Could not save avatar.');
    }

    if ($oldPath !== null && $oldPath !== '') {
        delete_avatar_file($oldPath);
    }
    return 'uploads/avatars/' . $filename;
}

function delete_avatar_file(?string $path): void
{
    if ($path === null || !str_starts_with($path, 'uploads/avatars/')) {
        return;
    }
    $directory = realpath(__DIR__ . '/../uploads/avatars');
    $file = realpath(__DIR__ . '/../' . $path);
    if ($directory !== false && $file !== false && dirname($file) === $directory && is_file($file)) {
        unlink($file);
    }
}