<?php

require_once __DIR__ . '/profiles.php';

/**
 * Compliance is 1 between the optimum points, 0 outside the outer limits,
 * and linear on each slope.
 *
 * @param array{lower: float, optimum_low: float, optimum_high: float, upper: float} $profile
 */
function profile_compliance(float $value, array $profile): float
{
    $lower = $profile['lower'];
    $optimumLow = $profile['optimum_low'];
    $optimumHigh = $profile['optimum_high'];
    $upper = $profile['upper'];

    if ($value < $lower || $value > $upper) {
        return 0.0;
    }

    if ($value >= $optimumLow && $value <= $optimumHigh) {
        return 1.0;
    }

    if ($value < $optimumLow) {
        $span = $optimumLow - $lower;
        if ($span == 0.0) {
            return 1.0;
        }

        return ($value - $lower) / $span;
    }

    $span = $upper - $optimumHigh;
    if ($span == 0.0) {
        return 1.0;
    }

    return ($upper - $value) / $span;
}

/**
 * @param array<string, float|null> $values
 * @param array<string, float> $criterionWeights
 * @param array<string, array<string, float>> $profiles
 * @return array{
 *   score: ?float,
 *   compliance: array<string, float>,
 *   missing: list<string>,
 *   weights: array<string, float>
 * }
 */
function room_score(array $values, array $criterionWeights, array $profiles): array
{
    $weighted = 0.0;
    $presentWeight = 0.0;
    $compliance = [];
    $missing = [];

    foreach ($criterionWeights as $criterion => $weight) {
        if (!array_key_exists($criterion, $values) || $values[$criterion] === null) {
            $missing[] = $criterion;
            continue;
        }

        $value = profile_compliance((float) $values[$criterion], $profiles[$criterion]);
        $compliance[$criterion] = $value;
        $weighted += $value * $weight;
        $presentWeight += $weight;
    }

    if ($presentWeight == 0.0) {
        return [
            'score' => null,
            'compliance' => [],
            'missing' => $missing,
            'weights' => [],
        ];
    }

    $weights = [];
    foreach ($compliance as $criterion => $value) {
        $weights[$criterion] = $criterionWeights[$criterion] / $presentWeight;
    }

    return [
        'score' => $weighted / $presentWeight,
        'compliance' => $compliance,
        'missing' => $missing,
        'weights' => $weights,
    ];
}

/**
 * @param list<array{name: string, values: array<string, float|null>}> $rooms
 * @param array<string, float> $criterionWeights
 * @param array<string, array<string, float>> $profiles
 * @return list<array<string, mixed>>
 */
function rank_rooms(array $rooms, array $criterionWeights, array $profiles): array
{
    $ranked = [];

    foreach ($rooms as $room) {
        $scored = room_score($room['values'], $criterionWeights, $profiles);
        $ranked[] = array_merge($room, $scored);
    }

    usort($ranked, function (array $left, array $right): int {
        if ($left['score'] === null && $right['score'] === null) {
            return strcmp($left['name'], $right['name']);
        }
        if ($left['score'] === null) {
            return 1;
        }
        if ($right['score'] === null) {
            return -1;
        }
        if ($left['score'] != $right['score']) {
            return $right['score'] <=> $left['score'];
        }

        return strcmp($left['name'], $right['name']);
    });

    $rank = 1;
    foreach ($ranked as $index => $room) {
        $ranked[$index]['rank'] = $room['score'] === null ? null : $rank;
        if ($room['score'] !== null) {
            $rank++;
        }
    }

    return $ranked;
}

function room_matches_facilities(
    array $room,
    int $minimumCapacity,
    bool $needsProjector,
    bool $needsComputers,
    bool $needsRobots
): bool {
    if ($room['capacity'] < $minimumCapacity) {
        return false;
    }
    if ($needsProjector && !$room['projector']) {
        return false;
    }
    if ($needsComputers && !$room['computers']) {
        return false;
    }
    if ($needsRobots && $room['robots'] <= 0) {
        return false;
    }

    return true;
}
