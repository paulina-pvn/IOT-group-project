<?php

require_once __DIR__ . '/sensor-common.php';

/**
 * Load sensor readings for one room over a period (use case 9 / API1).
 *
 * @param list<string>|null $quantities Subset of SENSOR_PHYSICAL_RANGES keys; null = all eight.
 * @return array{
 *   room: string,
 *   period_start: string,
 *   period_end: string,
 *   quantities: list<string>,
 *   readings: list<array<string, mixed>>
 * }
 */
function get_room_readings(
    string $roomName,
    string|DateTimeInterface $periodStart,
    string|DateTimeInterface $periodEnd,
    ?array $quantities = null
): array {
    $roomName = normalize_room_name($roomName);
    [$start, $end] = normalize_period($periodStart, $periodEnd);
    $selected = normalize_quantities($quantities);

    assert_sensor_room_exists($roomName);

    $columns = array_merge(['measured_at'], $selected);
    $sql = sprintf(
        'SELECT %s
         FROM sensor_readings
         WHERE room_name = $1
           AND measured_at >= $2::timestamptz
           AND measured_at <= $3::timestamptz
         ORDER BY measured_at ASC',
        implode(', ', $columns)
    );

    $rows = db_rows($sql, [
        $roomName,
        $start->format(DateTimeInterface::ATOM),
        $end->format(DateTimeInterface::ATOM),
    ]);

    $readings = [];
    foreach ($rows as $row) {
        $point = ['measured_at' => (string) $row['measured_at']];
        foreach ($selected as $quantity) {
            $value = $row[$quantity] ?? null;
            $point[$quantity] = $value === null ? null : (float) $value;
        }
        $readings[] = $point;
    }

    return [
        'room' => $roomName,
        'period_start' => $start->format(DateTimeInterface::ATOM),
        'period_end' => $end->format(DateTimeInterface::ATOM),
        'quantities' => $selected,
        'readings' => $readings,
    ];
}
