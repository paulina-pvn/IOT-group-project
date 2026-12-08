
<?php

require_once __DIR__ . '/../src/database/room-filtering.php';

$rooms = require __DIR__ . '/../src/database/sample-rooms.php';

// Compare the names of matching rooms with expected names.
function checkRooms($testName, $actualRooms, $expectedNames) {
    $actualNames = array_column($actualRooms, 'name');

    if ($actualNames === $expectedNames) {
        echo "PASS: $testName\n";
        return true;
    }

    echo "FAIL: $testName\n";
    echo "Expected: " . implode(', ', $expectedNames) . "\n";
    echo "Got: " . implode(', ', $actualNames) . "\n";
    return false;
}

$allPassed = true;

// Test 1: All rooms have at least 10 seats.
$allPassed = checkRooms(
    'Minimum capacity 10',
    filterRooms($rooms, 10, false, false),
    ['Room A', 'Room B', 'Room C']
) && $allPassed;

// Test 2: Room A is too small for 25 people.
$allPassed = checkRooms(
    'Minimum capacity 25',
    filterRooms($rooms, 25, false, false),
    ['Room B', 'Room C']
) && $allPassed;

// Test 3: Only Room C fits 40 people.
$allPassed = checkRooms(
    'Minimum capacity 40',
    filterRooms($rooms, 40, false, false),
    ['Room C']
) && $allPassed;

// Test 4: No rooms fit 60 people.
$allPassed = checkRooms(
    'Minimum capacity 60',
    filterRooms($rooms, 60, false, false),
    []
) && $allPassed;

// Test 5: Projector required for 25 people.
$allPassed = checkRooms(
    'Projector required',
    filterRooms($rooms, 25, true, false),
    ['Room B']
) && $allPassed;

// Test 6: Computers required for 30 people.
$allPassed = checkRooms(
    'Computers required',
    filterRooms($rooms, 30, false, true),
    ['Room B', 'Room C']
) && $allPassed;

// Test 7: Both projector and computers required.
$allPassed = checkRooms(
    'Both equipment types required',
    filterRooms($rooms, 10, true, true),
    ['Room B']
) && $allPassed;

if (!$allPassed) {
    exit(1);
}

echo "All filtering tests passed!\n";
