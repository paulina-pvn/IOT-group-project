<?php

require_once __DIR__ . '/../src/database/get-rooms-with-readings.php';
require_once __DIR__ . '/../src/database/room-profiles.php';
require_once __DIR__ . '/../src/database/ahp.php';

// Illustrative desired profiles.
// These are not finalized regulatory thresholds.
$profiles = [
    'temperature' => [16, 20, 24, 28],
    'humidity' => [20, 40, 60, 80],
    'co2' => [800, 1600],
    'light' => [100, 300, 600, 900],
    'noise' => [35, 70]
];

// Equal importance for all five criteria.
$criteria = ['temperature', 'humidity', 'co2', 'light', 'noise'];

$weights = array_fill_keys($criteria, 0.2);
$scoresByCriterion = array_fill_keys($criteria, []);
$skipped = [];

$rooms = get_rooms_with_readings();

foreach ($rooms as $room) {
    $scores = scoreRoomSensors($room, $profiles);

    if (!roomHasCompleteScores($scores)) {
        $skipped[$room['name']] = missingRoomScores($scores);
        continue;
    }

    foreach ($criteria as $criterion) {
        $scoresByCriterion[$criterion][$room['name']] =
            $scores[$criterion];
    }
}

echo "Rooms retrieved: " . count($rooms) . PHP_EOL;
echo "Rooms eligible for ranking: "
    . count($scoresByCriterion['temperature'])
    . PHP_EOL;

foreach ($skipped as $name => $missing) {
    echo "Skipped $name (missing: "
        . implode(', ', $missing) . ")" . PHP_EOL;
}

if (empty($scoresByCriterion['temperature'])) {
    echo "No rooms have complete sensor measurements." . PHP_EOL;
    exit(0);
}

$priorities = normalizedRoomPrioritiesByCriterion(
    $scoresByCriterion
);

$ranking = ahpRankRooms($weights, $priorities);

echo PHP_EOL . "AHP-based room ranking:" . PHP_EOL;

foreach ($ranking as $roomName => $score) {
    echo $roomName . ": "
        . number_format($score, 4)
        . PHP_EOL;
}
