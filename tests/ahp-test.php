
<?php

require_once __DIR__ . '/../src/database/ahp.php';
require_once __DIR__ . '/../src/database/room-profiles.php';

$passed = 0;
$failed = 0;

function checkAHP(bool $condition, string $message): void
{
    global $passed, $failed;

    if ($condition) {
        echo "PASS: $message\n";
        $passed++;
    } else {
        echo "FAIL: $message\n";
        $failed++;
    }
}

// Test 1: Professor's AHP example
$matrix = [
    [1, 1/5, 3],
    [5, 1, 7],
    [1/3, 1/7, 1]
];

$weights = ahpWeights($matrix);

checkAHP(
    abs($weights[0] - 0.188) < 0.001 &&
    abs($weights[1] - 0.731) < 0.001 &&
    abs($weights[2] - 0.081) < 0.001,
    "Professor's AHP weights"
);

// Test 2: Consistency ratio
$cr = ahpConsistencyRatio($matrix, $weights);

checkAHP(
    abs($cr - 0.0559) < 0.001,
    "AHP consistency ratio"
);

// Test 3: Invalid reciprocal comparisons
$rejected = false;

try {
    ahpWeights([
        [1, 5],
        [5, 1]
    ]);
} catch (InvalidArgumentException $e) {
    $rejected = true;
}

checkAHP($rejected, "Invalid matrix rejected");

// Test 4: Room priorities
$priorities = roomPriorities([
    "Room A" => 100,
    "Room B" => 60,
    "Room C" => 40
]);

checkAHP(
    abs($priorities["Room A"] - 0.5) < 0.000001 &&
    abs($priorities["Room B"] - 0.3) < 0.000001 &&
    abs($priorities["Room C"] - 0.2) < 0.000001,
    "Room priorities calculated"
);

// Test 5: All zero suitability scores
$zeroPriorities = roomPriorities([
    "Room A" => 0,
    "Room B" => 0,
    "Room C" => 0
]);

checkAHP(
    count($zeroPriorities) === 3 &&
    abs($zeroPriorities["Room A"] - 1/3) < 0.000001 &&
    abs($zeroPriorities["Room B"] - 1/3) < 0.000001 &&
    abs($zeroPriorities["Room C"] - 1/3) < 0.000001,
    "Zero suitability scores handled"
);

// Test 6: Missing environmental readings
$missing = missingRoomScores([
    "temperature" => 100,
    "humidity" => 80,
    "co2" => null,
    "light" => 90,
    "noise" => null
]);

checkAHP(
    $missing === ["co2", "noise"],
    "Missing sensor readings detected"
);

/**
 * Test final ranking using independently calculated
 * expected priorities.
 */
$testWeights = [
    'temperature' => 0.2,
    'humidity' => 0.2,
    'co2' => 0.2,
    'light' => 0.2,
    'noise' => 0.2
];

$testScores = [
    'temperature' => ['Room A' => 100, 'Room B' => 50],
    'humidity' => ['Room A' => 100, 'Room B' => 100],
    'co2' => ['Room A' => 30, 'Room B' => 90],
    'light' => ['Room A' => 0, 'Room B' => 100],
    'noise' => ['Room A' => 80, 'Room B' => 40]
];

$testPriorities = normalizedRoomPrioritiesByCriterion(
    $testScores
);

$testRanking = ahpRankRooms(
    $testWeights,
    $testPriorities
);

// Exact expected fractions:
// Room A = 5/12 = 0.416666...
// Room B = 7/12 = 0.583333...
$rankingCorrect =
    abs($testRanking['Room A'] - 5 / 12) < 0.000001 &&
    abs($testRanking['Room B'] - 7 / 12) < 0.000001 &&
    abs(array_sum($testRanking) - 1.0) < 0.000001 &&
    array_key_first($testRanking) === 'Room B';

if ($rankingCorrect) {
    echo "PASS: Final five-criterion AHP ranking\n";
    $passed++;
} else {
    echo "FAIL: Final five-criterion AHP ranking\n";
    $failed++;
}


// Test 8: Invalid suitability scores must be rejected.
$invalidScoreRejected = false;

try {
    roomPriorities([
        'Room A' => 100,
        'Room B' => 150
    ]);
} catch (InvalidArgumentException $e) {
    $invalidScoreRejected = true;
}

checkAHP(
    $invalidScoreRejected,
    "Invalid room suitability rejected"
);


// Test 9: Missing sensor values remain null.
$roomWithMissingSensors = [
    'temperature' => 22,
    'humidity' => 45,
    'co2' => null,
    'light' => 450,
    'noise' => null
];

// Illustrative profiles, not official regulatory thresholds.
$testProfiles = [
    'temperature' => [16, 20, 24, 28],
    'humidity' => [20, 40, 60, 80],
    'co2' => [800, 1600],
    'light' => [100, 300, 600, 900],
    'noise' => [35, 70]
];

$sensorScores = scoreRoomSensors(
    $roomWithMissingSensors,
    $testProfiles
);

checkAHP(
    $sensorScores['co2'] === null &&
    $sensorScores['noise'] === null &&
    abs($sensorScores['temperature'] - 100) < 0.000001 &&
    abs($sensorScores['humidity'] - 100) < 0.000001 &&
    abs($sensorScores['light'] - 100) < 0.000001,
    "Missing sensor values preserved"
);


// Test 10: CO2 and noise use lower-is-better scoring.
$co2Low = scoreLowerIsBetter(600, 800, 1600);
$co2Medium = scoreLowerIsBetter(1200, 800, 1600);
$co2High = scoreLowerIsBetter(1800, 800, 1600);

$noiseLow = scoreLowerIsBetter(25, 35, 70);
$noiseMedium = scoreLowerIsBetter(52.5, 35, 70);
$noiseHigh = scoreLowerIsBetter(80, 35, 70);

checkAHP(
    abs($co2Low - 100) < 0.000001 &&
    abs($co2Medium - 50) < 0.000001 &&
    abs($co2High - 0) < 0.000001 &&
    abs($noiseLow - 100) < 0.000001 &&
    abs($noiseMedium - 50) < 0.000001 &&
    abs($noiseHigh - 0) < 0.000001,
    "CO2 and noise lower-is-better scoring"
);






/* END OF TESTS */ 

echo "\nPassed: $passed | Failed: $failed\n";

exit($failed > 0 ? 1 : 0);