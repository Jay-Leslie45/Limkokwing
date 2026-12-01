<?php
require_once __DIR__ . '/../config.php';

/**
 * Minimal Supabase (PostgREST) client using cURL.
 * Returns ['status' => int, 'data' => array|null].
 */
function sb_call(string $table, string $method, string $query = '', ?array $body = null): array
{
    if (SUPABASE_SERVICE_KEY === '') {
        throw new RuntimeException('SUPABASE_SERVICE_KEY is not configured.');
    }

    $url = rtrim(SUPABASE_URL, '/') . '/rest/v1/' . $table . ($query !== '' ? '?' . $query : '');

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'apikey: ' . SUPABASE_SERVICE_KEY,
            'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
            'Content-Type: application/json',
            'Prefer: return=representation',
        ],
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }

    $raw = curl_exec($ch);
    if ($raw === false) {
        throw new RuntimeException('Could not reach Supabase: ' . curl_error($ch));
    }
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    return ['status' => $status, 'data' => json_decode($raw, true)];
}

/** Original users-table helper, kept so older code keeps working. */
function sb_request(string $method, string $query, ?array $body = null): array
{
    return sb_call(USERS_TABLE, $method, $query, $body);
}

/** Builds the error that is written to the PHP log (never shown to visitors). */
function sb_fail(string $action, string $table, array $res): RuntimeException
{
    $detail = is_array($res['data']) ? ($res['data']['message'] ?? '') : '';
    return new RuntimeException("Supabase $action failed on $table (HTTP {$res['status']})" . ($detail !== '' ? ": $detail" : '.'));
}

// ---------------------------------------------------------------
// Generic table helpers
// Filters use PostgREST operators, e.g. ['status' => 'eq.registered', 'id' => sb_in($ids)]
// ---------------------------------------------------------------

/** Builds an "in" filter value, e.g. in.(a,b,c) */
if (!function_exists('sb_in')) {
    function sb_in(array $ids): string
    {
        $clean = array_map(fn($v) => str_replace([',', '(', ')', '"'], '', (string) $v), array_values($ids));
        return 'in.(' . implode(',', $clean) . ')';
    }
}

function sb_query(array $filters = [], array $opts = []): string
{
    $params = $filters;
    $params['select'] = $opts['select'] ?? '*';
    if (!empty($opts['order'])) {
        $params['order'] = $opts['order'];
    }
    if (!empty($opts['limit'])) {
        $params['limit'] = (string) (int) $opts['limit'];
    }
    return http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/** Accept legacy PostgREST query strings as well as structured filters. */
function sb_normalize_query(array|string $filters, array $opts = []): array
{
    if (is_array($filters)) {
        return [$filters, $opts];
    }

    parse_str(ltrim($filters, '?'), $parsed);
    foreach (['select', 'order', 'limit'] as $option) {
        if (array_key_exists($option, $parsed)) {
            $opts[$option] = $parsed[$option];
            unset($parsed[$option]);
        }
    }
    return [$parsed, $opts];
}

/** SELECT rows. */
function sb_get(string $table, array|string $filters = [], array $opts = []): array
{
    [$filters, $opts] = sb_normalize_query($filters, $opts);
    $res = sb_call($table, 'GET', sb_query($filters, $opts));
    if ($res['status'] !== 200 || !is_array($res['data'])) {
        throw sb_fail('read', $table, $res);
    }
    return $res['data'];
}

/** SELECT one row or null. */
function sb_one(string $table, array|string $filters, array $opts = []): ?array
{
    [$filters, $opts] = sb_normalize_query($filters, $opts);
    $opts['limit'] = 1;
    return sb_get($table, $filters, $opts)[0] ?? null;
}

/** INSERT a row. Returns the new row, or null if a unique rule was violated. */
function sb_insert(string $table, array $row): ?array
{
    $res = sb_call($table, 'POST', '', $row);
    if ($res['status'] === 409) {
        return null;
    }
    if ($res['status'] !== 201) {
        throw sb_fail('insert', $table, $res);
    }
    return $res['data'][0] ?? [];
}

/** UPDATE the rows that match the filters. A filter is required so a bug can never update every row. */
if (!function_exists('sb_patch')) {
    function sb_patch(string $table, array|string $filters, array $row): array
    {
        [$filters] = sb_normalize_query($filters);
        if (!$filters) {
            throw new RuntimeException("Refusing to update $table without a filter.");
        }
        $res = sb_call($table, 'PATCH', http_build_query($filters, '', '&', PHP_QUERY_RFC3986), $row);
        if ($res['status'] !== 200) {
            throw sb_fail('update', $table, $res);
        }
        return is_array($res['data']) ? $res['data'] : [];
    }
}

/** DELETE the rows that match the filters. A filter is required so a bug can never empty a table. */
if (!function_exists('sb_remove')) {
    function sb_remove(string $table, array|string $filters): int
    {
        [$filters] = sb_normalize_query($filters);
        if (!$filters) {
            throw new RuntimeException("Refusing to delete from $table without a filter.");
        }
        $res = sb_call($table, 'DELETE', http_build_query($filters, '', '&', PHP_QUERY_RFC3986));
        if ($res['status'] !== 200 && $res['status'] !== 204) {
            throw sb_fail('delete', $table, $res);
        }
        return is_array($res['data']) ? count($res['data']) : 0;
    }
}

function sb_find_user_by_email(string $email): ?array
{
    return sb_one(USERS_TABLE, ['email' => 'eq.' . $email]);
}

function sb_find_user_by_id($id): ?array
{
    return sb_one(USERS_TABLE, ['id' => 'eq.' . (string) $id]);
}

function sb_create_user(string $name, string $email, string $hash): ?array
{
    return sb_insert(USERS_TABLE, [
        'full_name' => $name,
        'email' => $email,
        'password_hash' => $hash,
    ]);
}

function sb_update_user($id, array $fields): void
{
    sb_patch(USERS_TABLE, ['id' => 'eq.' . (string) $id], $fields);
}