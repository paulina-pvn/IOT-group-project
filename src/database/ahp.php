
<?php

/**
 * Calculate AHP priority weights using the geometric mean of each comparison matrix row, the resulting weights add up to 1.
 */
function ahpWeights(array $matrix): array
{
    ahpValidateMatrix($matrix);

    $n = count($matrix);

    if ($n === 0) {
        throw new InvalidArgumentException(
            'The comparison matrix cannot be empty.'
        );
    }

    $geometricMeans = [];

    foreach ($matrix as $row) {
        if (!is_array($row) || count($row) !== $n) {
            throw new InvalidArgumentException(
                'The comparison matrix must be square.'
            );
        }

        $product = 1.0;

        foreach ($row as $value) {
            if (!is_numeric($value) || $value <= 0) {
                throw new InvalidArgumentException(
                    'Comparison values must be positive numbers.'
                );
            }

            $product *= (float) $value;
        }

        $geometricMeans[] = pow($product, 1 / $n);
    }

    $total = array_sum($geometricMeans);

    return array_map(
        fn($mean) => $mean / $total,
        $geometricMeans
    );
}


/**
 * Calculate the AHP consistency ratio, a consistency ratio below 0.10 indicates acceptable consistency
 */
function ahpConsistencyRatio(array $matrix, array $weights): float
{
    $n = count($matrix);

    if ($n !== count($weights) || $n === 0) {
        throw new InvalidArgumentException(
            'Matrix and weights must have matching sizes.'
        );
    }

    // Standard Random Index values.
    $randomIndex = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49
    ];

    if (!isset($randomIndex[$n])) {
        throw new InvalidArgumentException(
            'Unsupported number of criteria.'
        );
    }

    // One or two criteria are always consistent
    // when their comparison matrices are reciprocal.
    if ($n <= 2) {
        return 0.0;
    }

    $lambdaMax = 0.0;

    for ($i = 0; $i < $n; $i++) {
        $weightedSum = 0.0;

        for ($j = 0; $j < $n; $j++) {
            $weightedSum += $matrix[$i][$j] * $weights[$j];
        }

        $lambdaMax += $weightedSum / $weights[$i];
    }

    $lambdaMax /= $n;

    $consistencyIndex = ($lambdaMax - $n) / ($n - 1);

    return max(
        0.0,
        $consistencyIndex / $randomIndex[$n]
    );
}


/**
 * validate an AHP pairwise comparison matrix
 */
function ahpValidateMatrix(array $matrix): void
{
    $n = count($matrix);

    if ($n === 0 || $n > 10) {
        throw new InvalidArgumentException(
            'The matrix must contain between 1 and 10 criteria.'
        );
    }

    for ($i = 0; $i < $n; $i++) {
        if (!isset($matrix[$i]) || count($matrix[$i]) !== $n) {
            throw new InvalidArgumentException(
                'The comparison matrix must be square.'
            );
        }

        for ($j = 0; $j < $n; $j++) {
            $value = $matrix[$i][$j];

            if (!is_numeric($value) || !is_finite((float) $value)) {
                throw new InvalidArgumentException(
                    'Comparison values must be finite numbers.'
                );
            }

            $value = (float) $value;

            if ($value <= 0) {
                throw new InvalidArgumentException(
                    'Comparison values must be positive.'
                );
            }

            // Valid Saaty values are 1..9 and their reciprocals.
            $valid = false;

            for ($scale = 1; $scale <= 9; $scale++) {
                if (
                    abs($value - $scale) < 0.000001 ||
                    abs($value - 1 / $scale) < 0.000001
                ) {
                    $valid = true;
                    break;
                }
            }

            if (!$valid) {
                throw new InvalidArgumentException(
                    'Comparison value is not on the Saaty scale.'
                );
            }

            if ($i === $j && abs($value - 1.0) > 0.000001) {
                throw new InvalidArgumentException(
                    'Diagonal values must equal 1.'
                );
            }

            if (
                $i !== $j &&
                abs($value * (float) $matrix[$j][$i] - 1.0) > 0.000001
            ) {
                throw new InvalidArgumentException(
                    'Comparison matrix must be reciprocal.'
                );
            }
        }
    }
}


/**
 * Convert room suitability scores into relative priorities.
 *
 * Input:
 * ['Room A' => 100, 'Room B' => 60, 'Room C' => 40]
 *
 * Output:
 * ['Room A' => 0.5, 'Room B' => 0.3, 'Room C' => 0.2]
 */
function roomPriorities(array $scores): array {
    if (empty($scores)) {
        throw new InvalidArgumentException(
            'Room scores cannot be empty.'
        );
    }

    foreach ($scores as $room => $score) {
        if (
            !is_numeric($score) ||
            !is_finite((float) $score) ||
            $score < 0 ||
            $score > 100
        ) {
            throw new InvalidArgumentException(
                "Invalid suitability score for: $room"
            );
        }
    }

    $total = array_sum($scores);

    
    if ($total <= 0) {
        // All rooms are equally unsuitable for this criterion.
        // Give each room an equal relative priority.
        $equalPriority = 1.0 / count($scores);

        return array_fill_keys(
            array_keys($scores),
            $equalPriority
        );
    }


    $priorities = [];

    foreach ($scores as $room => $score) {
        $priorities[$room] = (float) $score / $total;
    }

    return $priorities;
}


/**
 * Combine AHP criterion weights and room priorities, returns final room priorities sorted highest first
 */
function ahpRankRooms(array $weights,array $priorities): array {
    if (empty($weights) || empty($priorities)) {
        throw new InvalidArgumentException(
            'Weights and priorities cannot be empty.'
        );
    }

    $results = [];

    foreach ($weights as $criterion => $weight) {
        if (
            !is_numeric($weight) ||
            !is_finite((float) $weight) ||
            $weight < 0
        ) {
            throw new InvalidArgumentException(
                "Invalid weight for: $criterion"
            );
        }

        if (!isset($priorities[$criterion])) {
            throw new InvalidArgumentException(
                "Missing priorities for: $criterion"
            );
        }

        foreach ($priorities[$criterion] as $room => $priority) {
            if (
                !is_numeric($priority) ||
                !is_finite((float) $priority) ||
                $priority < 0
            ) {
                throw new InvalidArgumentException(
                    "Invalid priority for: $room"
                );
            }

            $results[$room] = ($results[$room] ?? 0)
                + $weight * $priority;
        }
    }

    arsort($results, SORT_NUMERIC);

    return $results;
}


/**
 * Build a reciprocal room-comparison matrix
 * from environmental suitability scores.
 *
 * The order of rows and columns matches
 * the order of room names in $scores.
 */
function roomComparisonMatrix(array $scores): array
{
    if (empty($scores)) {
        throw new InvalidArgumentException(
            'Room scores cannot be empty.'
        );
    }

    $values = array_values($scores);
    $n = count($values);
    $matrix = [];

    foreach ($values as $score) {
        if (
            !is_numeric($score) ||
            !is_finite((float) $score) ||
            $score < 0 ||
            $score > 100
        ) {
            throw new InvalidArgumentException(
                'Suitability scores must be between 0 and 100.'
            );
        }
    }

    for ($i = 0; $i < $n; $i++) {
        $matrix[$i] = [];

        for ($j = 0; $j < $n; $j++) {
            if ($i === $j) {
                $matrix[$i][$j] = 1.0;
                continue;
            }

            // Avoid division by zero.
            $a = max(1.0, (float) $values[$i]);
            $b = max(1.0, (float) $values[$j]);

            $ratio = $a / $b;

            // Limit comparison intensity to 1/9 ... 9.
            $matrix[$i][$j] = max(
                1 / 9,
                min(9.0, $ratio)
            );
        }
    }

    return $matrix;
}


/**
 * Convert a continuous room comparison matrix
 * into discrete Saaty-scale comparisons.
 *
 * Values are 1..9 or their reciprocals.
 */
function roomSaatyMatrix(array $matrix): array
{
    $n = count($matrix);
    $result = [];

    if ($n === 0) {
        throw new InvalidArgumentException(
            'Room comparison matrix cannot be empty.'
        );
    }

    for ($i = 0; $i < $n; $i++) {
        if (!isset($matrix[$i]) || count($matrix[$i]) !== $n) {
            throw new InvalidArgumentException(
                'Room comparison matrix must be square.'
            );
        }

        $result[$i] = array_fill(0, $n, 1.0);
    }

    for ($i = 0; $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
            $value = $matrix[$i][$j];
            $reverse = $matrix[$j][$i];

            if (
                !is_numeric($value) ||
                !is_numeric($reverse) ||
                !is_finite((float) $value) ||
                !is_finite((float) $reverse) ||
                $value <= 0 ||
                $reverse <= 0 ||
                abs((float) $value * (float) $reverse - 1) > 0.000001
            ) {
                throw new InvalidArgumentException(
                    'Room comparisons must be positive and reciprocal.'
                );
            }

            $value = (float) $value;

            if ($value >= 1) {
                $comparison = (float) min(9, max(1, round($value)));
            } else {
                $comparison = 1.0 /
                    min(9, max(1, round(1.0 / $value)));
            }

            $result[$i][$j] = $comparison;
            $result[$j][$i] = 1.0 / $comparison;
        }
    }

    return $result;
}


/**
 * Calculate AHP room priorities for each environmental criterion.
 *
 * Input:
 * [
 *     'temperature' => ['Room A' => 100, 'Room B' => 50],
 *     'noise' => ['Room A' => 40, 'Room B' => 80]
 * ]
 *
 * Returns priorities and consistency ratios.
 */
function ahpRoomPrioritiesByCriterion(array $scoresByCriterion): array
{
    $priorities = [];
    $consistencyRatios = [];
    $expectedRooms = null;

    if (empty($scoresByCriterion)) {
        throw new InvalidArgumentException(
            'At least one criterion is required.'
        );
    }

    foreach ($scoresByCriterion as $criterion => $roomScores) {
        if (!is_array($roomScores) || empty($roomScores)) {
            throw new InvalidArgumentException(
                "No room scores for: $criterion"
            );
        }

        // Every criterion must compare the same rooms.
        $roomNames = array_keys($roomScores);
        sort($roomNames);

        if ($expectedRooms === null) {
            $expectedRooms = $roomNames;
        } elseif ($roomNames !== $expectedRooms) {
            throw new InvalidArgumentException(
                'All criteria must contain the same rooms.'
            );
        }

        // Build comparisons and convert them to Saaty values.
        $matrix = roomSaatyMatrix(
            roomComparisonMatrix($roomScores)
        );

        // Calculate AHP priorities.
        $weights = ahpWeights($matrix);
        $cr = ahpConsistencyRatio($matrix, $weights);

        // Keep consistency information visible.
        $consistencyRatios[$criterion] = $cr;

        if ($cr >= 0.10) {
            throw new InvalidArgumentException(
                "Inconsistent room comparisons for: $criterion"
            );
        }

        $priorities[$criterion] = array_combine(
            array_keys($roomScores),
            $weights
        );
    }

    return [
        'priorities' => $priorities,
        'consistency_ratios' => $consistencyRatios
    ];
}


/**
 * Calculate room priorities from suitability scores for each environmental criterion
 * This avoids converting sensor measurements into discrete Saaty pairwise comparisons
 */
function normalizedRoomPrioritiesByCriterion(
    array $scoresByCriterion
): array {
    if (empty($scoresByCriterion)) {
        throw new InvalidArgumentException(
            'At least one criterion is required.'
        );
    }

    $priorities = [];
    $expectedRooms = null;

    foreach ($scoresByCriterion as $criterion => $roomScores) {
        if (!is_array($roomScores) || empty($roomScores)) {
            throw new InvalidArgumentException(
                "No room scores for: $criterion"
            );
        }

        $roomNames = array_keys($roomScores);
        sort($roomNames);

        if ($expectedRooms === null) {
            $expectedRooms = $roomNames;
        } elseif ($roomNames !== $expectedRooms) {
            throw new InvalidArgumentException(
                'All criteria must contain the same rooms.'
            );
        }

        $priorities[$criterion] = roomPriorities($roomScores);
    }

    return $priorities;
}

