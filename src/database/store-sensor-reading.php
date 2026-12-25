<?php

require_once __DIR__ . '/sensor-common.php';

/**
 * Validate and store one Arduino / Raspberry Pi reading in sensor_readings.
 *
 * Use case 13 sends one quantity per message. Several messages may share the
 * same timestamp: empty columns are filled, existing values are never overwritten.
 *
 * @param string $roomName Room id as stored in sensor_rooms (e.g. Room_1).
 * @param string|DateTimeInterface $measuredAt Timestamp of the reading.
 * @param array<string, mixed> $values Quantity => value (temperature, humidity, …).
 * @return array{
 *   stored: bool,
 *   duplicate: bool,
 *   accepted: array<string, float>,
 *   rejected: array<string, array{value: mixed, reason: string}>
 * }
 */
function store_sensor_reading(string $roomName, string|DateTimeInterface $measuredAt, array $values): array
{
    $roomName = normalize_room_name($roomName);
    $timestamp = normalize_measured_at($measuredAt);
    assert_measured_at_not_in_future($timestamp);
    [$accepted, $rejected] = validate_sensor_values($roomName, $timestamp, $values);

    if ($accepted === []) {
        return [
            'stored' => false,
            'duplicate' => false,
            'accepted' => [],
            'rejected' => $rejected,
        ];
    }

    assert_sensor_room_exists($roomName);

    $columns = ['room_name', 'measured_at'];
    $placeholders = ['$1', '$2'];
    $params = [$roomName, $timestamp];
    $index = 3;

    foreach (array_keys(SENSOR_PHYSICAL_RANGES) as $quantity) {
        $columns[] = $quantity;
        if (array_key_exists($quantity, $accepted)) {
            $placeholders[] = '$' . $index;
            $params[] = $accepted[$quantity];
            $index++;
        } else {
            $placeholders[] = 'NULL';
        }
    }

    $setParts = [];
    $whereParts = [];
    foreach (array_keys($accepted) as $quantity) {
        $setParts[] = "{$quantity} = COALESCE(sensor_readings.{$quantity}, EXCLUDED.{$quantity})";
        $whereParts[] = "sensor_readings.{$quantity} IS NULL";
    }

    $sql = sprintf(
        'INSERT INTO sensor_readings (%s) VALUES (%s)
         ON CONFLICT (room_name, measured_at) DO UPDATE SET %s
         WHERE %s
         RETURNING room_name',
        implode(', ', $columns),
        implode(', ', $placeholders),
        implode(', ', $setParts),
        implode(' OR ', $whereParts)
    );

    $rows = db_rows($sql, $params);
    $stored = $rows !== [];

    return [
        'stored' => $stored,
        'duplicate' => !$stored,
        'accepted' => $accepted,
        'rejected' => $rejected,
    ];
}

/**
 * @return array{0: array<string, float>, 1: array<string, array{value: mixed, reason: string}>}
 */
function validate_sensor_values(string $roomName, string $timestamp, array $values): array
{
    $accepted = [];
    $rejected = [];

    foreach ($values as $quantity => $value) {
        if (!isset(SENSOR_PHYSICAL_RANGES[$quantity])) {
            $reason = 'Unknown quantity';
            $rejected[$quantity] = ['value' => $value, 'reason' => $reason];
            log_rejected_sensor_value($roomName, $timestamp, $quantity, $value, $reason);
            continue;
        }

        if ($value === null || $value === '') {
            continue;
        }

        if (!is_numeric($value)) {
            $reason = 'Value is not numeric';
            $rejected[$quantity] = ['value' => $value, 'reason' => $reason];
            log_rejected_sensor_value($roomName, $timestamp, $quantity, $value, $reason);
            continue;
        }

        $number = (float) $value;

        if (!is_finite($number)) {
            $reason = 'Value is not a finite number';
            $rejected[$quantity] = ['value' => $value, 'reason' => $reason];
            log_rejected_sensor_value($roomName, $timestamp, $quantity, $value, $reason);
            continue;
        }

        $range = SENSOR_PHYSICAL_RANGES[$quantity];

        if ($number < $range['min'] || $number > $range['max']) {
            $reason = sprintf(
                'Outside physical range %s…%s %s',
                $range['min'],
                $range['max'],
                $range['unit']
            );
            $rejected[$quantity] = ['value' => $number, 'reason' => $reason];
            log_rejected_sensor_value($roomName, $timestamp, $quantity, $number, $reason);
            continue;
        }

        $accepted[$quantity] = $number;
    }

    return [$accepted, $rejected];
}

function log_rejected_sensor_value(
    string $roomName,
    string $timestamp,
    string $quantity,
    mixed $value,
    string $reason
): void {
    if (is_float($value) && is_nan($value)) {
        $printable = 'NAN';
    } elseif (is_float($value) && is_infinite($value)) {
        $printable = $value > 0 ? 'INF' : '-INF';
    } elseif (is_scalar($value)) {
        $printable = (string) $value;
    } else {
        $printable = json_encode($value);
    }

    error_log(sprintf(
        '[ComfortRoom] Rejected sensor value room=%s quantity=%s value=%s at=%s (%s)',
        $roomName,
        $quantity,
        $printable,
        $timestamp,
        $reason
    ));
}
