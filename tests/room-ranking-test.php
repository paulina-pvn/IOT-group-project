
<?php

require_once __DIR__ . '/../src/database/room-scoring.php';

$rooms = require __DIR__ . '/../src/database/sample-rooms.php';

// Give each room a score.
foreach ($rooms as &$room) {
    $room['score'] = demoScore($room, 'balanced');
}
unset($room);

// Sort rooms from highest to lowest score.
usort($rooms, function ($a, $b) {
    return $b['score'] <=> $a['score'];
});

// Check the expected ranking.
$actualNames = array_column($rooms, 'name');
$expectedNames = ['Room A', 'Room B', 'Room C'];

if ($actualNames === $expectedNames) {
    echo "PASS: Rooms ranked by highest score\n";
    echo "All ranking tests passed!\n";
} else {
    echo "FAIL: Incorrect room ranking\n";
    echo "Expected: " . implode(', ', $expectedNames) . "\n";
    echo "Got: " . implode(', ', $actualNames) . "\n";
    exit(1);
}
