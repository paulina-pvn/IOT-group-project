<?php

function database_url(): string
{
    $path = dirname(__DIR__) . '/.env';
    if (!is_readable($path)) {
        throw new RuntimeException('Database settings were not found.');
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        if (str_starts_with($line, 'DATABASE_URL=')) {
            return trim(substr($line, strlen('DATABASE_URL=')), "\"'");
        }
    }

    throw new RuntimeException('Database settings were not found.');
}

function db_query(string $query, array $params = []): array
{
    $databaseUrl = database_url();
    $parts = parse_url($databaseUrl);
    $host = preg_replace('/^[^.]+\./', 'api.', $parts['host']);

    $body = json_encode([
        'query' => $query,
        'params' => $params,
    ]);

    $handle = curl_init("https://{$host}/sql");
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Neon-Connection-String: ' . $databaseUrl,
        ],
    ]);

    $response = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);

    if ($response === false || $status >= 400) {
        $detail = is_string($response) ? trim($response) : '';
        if ($detail !== '') {
            error_log("[ComfortRoom] Neon SQL error ({$status}): {$detail}");
        } else {
            error_log("[ComfortRoom] Neon SQL request failed with status {$status}");
        }

        throw new RuntimeException('The database could not be reached.');
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || !isset($decoded['rows'])) {
        error_log('[ComfortRoom] Neon SQL returned an unexpected response.');
        throw new RuntimeException('The database could not be reached.');
    }

    return $decoded;
}

function db_rows(string $query, array $params = []): array
{
    return db_query($query, $params)['rows'];
}
