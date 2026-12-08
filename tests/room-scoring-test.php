
<?php

// Load the scoring function and sample room data.
require_once __DIR__ . '/../src/database/room-scoring.php';

$rooms = require __DIR__ . '/../src/database/sample-rooms.php';

// Room B is the second sample room.
$roomB = $rooms[1];

// A simple test helper.
function checkScore($testName, $actual, $expected) {
    if ($actual == $expected) {
        echo "PASS: $testName\n";
        return true;
    }

    echo "FAIL: $testName\n";
    echo "Expected: $expected, Got: $actual\n";
    return false;
}

$allPassed = true;

// Test 1: Balanced comfort
$allPassed = checkScore(
    'Room B - Balanced comfort',
    demoScore($roomB, 'balanced'),
    91
) && $allPassed;

// Test 2: Quiet environment
$allPassed = checkScore(
    'Room B - Quiet environment',
    demoScore($roomB, 'quiet'),
    85
) && $allPassed;

// Test 3: Better air quality
$allPassed = checkScore(
    'Room B - Better air quality',
    demoScore($roomB, 'air'),
    88
) && $allPassed;

if (!$allPassed) {
    exit(1);
}

echo "All scoring tests passed!\n";
