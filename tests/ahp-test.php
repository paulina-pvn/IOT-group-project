<?php

require_once __DIR__ . '/../src/ranking/ahp.php';
require_once __DIR__ . '/../src/ranking/score.php';

$failed = false;

function check(string $name, bool $condition, string $detail = ''): void
{
    global $failed;

    if ($condition) {
        echo "PASS: $name\n";
        return;
    }

    $failed = true;
    echo "FAIL: $name";
    if ($detail !== '') {
        echo " ($detail)";
    }
    echo "\n";
}

function near(float $actual, float $expected, float $tolerance = 1e-6): bool
{
    return abs($actual - $expected) <= $tolerance;
}

$default = ahp_from_comparisons(default_comparisons());
check('default comparisons are accepted', $default['ok'] && $default['accepted']);
check('default air weight is 37.5%', near($default['group_weights']['air'], 0.375));
check('default thermal weight is 37.5%', near($default['group_weights']['thermal'], 0.375));
check('default acoustic weight is 12.5%', near($default['group_weights']['acoustic'], 0.125));
check('default visual weight is 12.5%', near($default['group_weights']['visual'], 0.125));
check('default matrix is consistent', near($default['consistency_ratio'], 0.0, 1e-6));
check('default lambda max is 4', near($default['lambda_max'], 4.0, 1e-6));
check('CO₂ gets one quarter of the air group', near($default['criterion_weights']['co2'], 0.09375));
check('temperature gets half of the thermal group', near($default['criterion_weights']['temperature'], 0.1875));
check('sound gets the whole acoustic group', near($default['criterion_weights']['sound'], 0.125));

$invalid = saaty_to_float('10');
check('Saaty value 10 is rejected', $invalid === null);
check('reciprocal 1/9 is accepted', near(saaty_to_float('1/9'), 1 / 9));

$cycle = ahp_principal(
    [
        [1.0, 9.0, 1.0 / 9.0],
        [1.0 / 9.0, 1.0, 9.0],
        [9.0, 1.0 / 9.0, 1.0],
    ],
    ['air', 'thermal', 'acoustic']
);
check('a three-group cycle is inconsistent', $cycle['consistency_ratio'] > AHP_CONSISTENCY_LIMIT);
check('a symmetric cycle keeps equal weights', near($cycle['weights'][0], 1 / 3, 1e-6) && near($cycle['weights'][1], 1 / 3, 1e-6));
check(
    'cycle lambda max is the common row sum',
    near($cycle['lambda_max'], 1.0 + 9.0 + (1.0 / 9.0), 1e-6)
);

$broken = ahp_from_comparisons([
    'air|thermal' => 9.0,
    'air|acoustic' => 1.0 / 9.0,
    'air|visual' => 3.0,
    'thermal|acoustic' => 9.0,
    'thermal|visual' => 3.0,
    'acoustic|visual' => 1.0,
]);
check('contradictory comparisons are not accepted', $broken['ok'] && !$broken['accepted']);
check(
    'the least consistent pair is air versus acoustic',
    $broken['most_inconsistent_pair']['left'] === 'air'
        && $broken['most_inconsistent_pair']['right'] === 'acoustic'
);

$direct = ahp_from_group_weights([
    'air' => 0.5,
    'thermal' => 0.5,
    'acoustic' => 0.0,
    'visual' => 0.0,
]);
check('direct weights that sum to 1 are accepted', $direct['ok'] && $direct['accepted']);
check('a direct air weight is split across four criteria', near($direct['criterion_weights']['co2'], 0.125));
$badWeights = ahp_from_group_weights([
    'air' => 0.5,
    'thermal' => 0.5,
    'acoustic' => 0.5,
    'visual' => 0.0,
]);
check('group weights that do not sum to 1 are rejected', !$badWeights['ok']);

$profiles = default_profiles();
check('a value inside the optimum scores 1', near(profile_compliance(22.0, $profiles['temperature']), 1.0));
check('a value outside the limits scores 0', near(profile_compliance(30.0, $profiles['temperature']), 0.0));
check('the lower limit itself scores 0', near(profile_compliance(19.0, $profiles['temperature']), 0.0));
check(
    'the middle of a slope scores one half',
    near(profile_compliance(19.5, $profiles['temperature']), 0.5)
);
check(
    'category II CO₂, 1200 ppm, sits on the falling slope',
    near(profile_compliance(1200.0, $profiles['co2']), (1750.0 - 1200.0) / (1750.0 - 950.0))
);
check('45 dB is halfway from the classroom limit to 55 dB', near(profile_compliance(45.0, $profiles['sound']), 0.5));

$onlyTemperature = room_score(
    ['temperature' => 19.5],
    $default['criterion_weights'],
    $profiles
);
check('a room with only one measured criterion keeps that compliance', near($onlyTemperature['score'], 0.5));
check('the missing criteria are listed', count($onlyTemperature['missing']) === 7);

$quiet = [
    'name' => 'Quiet',
    'values' => ['sound' => 35.0, 'co2' => 1750.0],
];
$fresh = [
    'name' => 'Fresh',
    'values' => ['sound' => 55.0, 'co2' => 0.0],
];
$defaultRanking = rank_rooms([$fresh, $quiet], $default['criterion_weights'], $profiles);
check('with the default weights the quieter room ranks first', $defaultRanking[0]['name'] === 'Quiet');
check(
    'the default quiet-room score matches the hand calculation',
    near($defaultRanking[0]['score'], 0.125 / (0.125 + 0.09375))
);

$airFirst = ahp_from_comparisons([
    'air|thermal' => 9.0,
    'air|acoustic' => 9.0,
    'air|visual' => 9.0,
    'thermal|acoustic' => 1.0,
    'thermal|visual' => 1.0,
    'acoustic|visual' => 1.0,
]);
$airRanking = rank_rooms([$quiet, $fresh], $airFirst['criterion_weights'], $profiles);
check('raising air quality above sound puts the fresher room first', $airRanking[0]['name'] === 'Fresh');
check('the same two rooms and the same weights rank the same way again', $airRanking[0]['name'] === rank_rooms([$fresh, $quiet], $airFirst['criterion_weights'], $profiles)[0]['name']);

if ($failed) {
    exit(1);
}

echo "All AHP tests passed.\n";
