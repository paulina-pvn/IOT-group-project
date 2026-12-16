<?php

require_once __DIR__ . '/sensor-common.php';

/**
 * Load the facilities of one room (use case 8 / API1).
 *
 * Missing equipment is returned as false / 0, never as null.
 *
 * @return array{
 *   name: string,
 *   videoprojector: bool,
 *   seating_capacity: int,
 *   computers: int,
 *   robots_for_training: int
 * }
 */
function get_room_facilities(string $roomName): array
{
    $roomName = normalize_room_name($roomName);

    $rows = db_rows(
        'SELECT name,
                videoprojector,
                seating_capacity,
                computers,
                robots_for_training
         FROM sensor_rooms
         WHERE name = $1
         LIMIT 1',
        [$roomName]
    );

    if ($rows === []) {
        throw new InvalidArgumentException("Unknown room: {$roomName}");
    }

    $row = $rows[0];

    return [
        'name' => (string) $row['name'],
        'videoprojector' => in_array($row['videoprojector'], [true, 't', 'true', '1', 1], true),
        'seating_capacity' => (int) ($row['seating_capacity'] ?? 0),
        'computers' => (int) ($row['computers'] ?? 0),
        'robots_for_training' => (int) ($row['robots_for_training'] ?? 0),
    ];
}
