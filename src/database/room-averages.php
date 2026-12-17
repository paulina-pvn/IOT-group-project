<?php

require_once dirname(__DIR__) . '/db.php';
require_once dirname(__DIR__) . '/ranking/profiles.php';

/**
 * Averages over the 30 minutes up to and including the latest stored reading.
 * That timestamp is the reference time for every room.
 *
 * @return array{reference: ?string, rooms: list<array<string, mixed>>}
 */
function load_room_averages(): array
{
    $rows = db_rows(
        'SELECT ref.measured_at AS reference_time,
                r.name,
                r.seating_capacity,
                r.videoprojector,
                r.computers,
                r.robots_for_training,
                avg(s.temperature) AS temperature,
                avg(s.humidity) AS humidity,
                avg(s.co2) AS co2,
                avg(s.light) AS light,
                avg(s.sound) AS sound,
                avg(s.voc) AS voc,
                avg(s.pm25) AS pm25,
                avg(s.pm10) AS pm10
         FROM sensor_rooms r
         CROSS JOIN (
             SELECT max(measured_at) AS measured_at FROM sensor_readings
         ) ref
         LEFT JOIN sensor_readings s
           ON s.room_name = r.name
          AND ref.measured_at IS NOT NULL
          AND s.measured_at >= ref.measured_at - interval \'30 minutes\'
          AND s.measured_at <= ref.measured_at
         GROUP BY ref.measured_at, r.name, r.seating_capacity, r.videoprojector,
                  r.computers, r.robots_for_training
         ORDER BY r.name'
    );

    $reference = null;
    $rooms = [];

    foreach ($rows as $row) {
        $reference ??= $row['reference_time'] !== null ? (string) $row['reference_time'] : null;
        $computerCount = (int) $row['computers'];
        $robotCount = (int) $row['robots_for_training'];

        $values = [];
        foreach (array_keys(AHP_CRITERIA) as $criterion) {
            $values[$criterion] = $row[$criterion] === null ? null : (float) $row[$criterion];
        }

        $rooms[] = [
            'name' => (string) $row['name'],
            'capacity' => (int) $row['seating_capacity'],
            'projector' => in_array($row['videoprojector'], [true, 't', 'true', '1', 1], true),
            'computers' => $computerCount > 0,
            'computer_count' => $computerCount,
            'robots' => $robotCount,
            'values' => $values,
        ];
    }

    return [
        'reference' => $reference,
        'rooms' => $rooms,
    ];
}
