
<?php

require_once dirname(__DIR__) . '/db.php';

/**
 * Get each room and its latest historical sensor reading.
 */
function get_rooms_with_readings(): array
{
    $rows = db_rows(
        'SELECT
            r.name,
            r.seating_capacity AS capacity,
            r.videoprojector AS projector,
            r.computers,
            s.measured_at,
            s.temperature,
            s.humidity,
            s.co2,
            s.light,
            s.sound AS noise
         FROM sensor_rooms r
         JOIN LATERAL (
             SELECT *
             FROM sensor_readings
             WHERE room_name = r.name
             ORDER BY measured_at DESC
             LIMIT 1
         ) s ON true
         ORDER BY r.name'
    );

    $rooms = [];

    foreach ($rows as $row) {
        $rooms[] = [
            'name' => $row['name'],
            'capacity' => (int) $row['capacity'],
            'projector' => in_array(
                $row['projector'],
                [true, 't', 'true', '1', 1],
                true
            ),
            'computers' => (int) $row['computers'] > 0,
            'temperature' => $row['temperature'] === null ? null : (float) $row['temperature'],
            'humidity' => $row['humidity'] === null ? null : (float) $row['humidity'],
            'co2' => $row['co2'] === null ? null : (float) $row['co2'],
            'light' => $row['light'] === null ? null : (float) $row['light'],
            'noise' => $row['noise'] === null ? null : (float) $row['noise'],
            'measured_at' => $row['measured_at'],
        ];
    }

    return $rooms;
}
