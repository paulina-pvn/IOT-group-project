
<?php

/**
 * Score a sensor value against a desired profile, return suitability score between 0 and 100
 */
function scoreSensorValue(
    float $value,
    float $minimum,
    float $preferredMin,
    float $preferredMax,
    float $maximum
): float {
    if (!(
        $minimum < $preferredMin &&
        $preferredMin <= $preferredMax &&
        $preferredMax < $maximum
    )) {
        throw new InvalidArgumentException(
            'Invalid desired profile.'
        );
    }

    // Completely outside the acceptable range.
    if ($value <= $minimum || $value >= $maximum) {
        return 0.0;
    }

    // Inside the preferred range.
    if ($value >= $preferredMin && $value <= $preferredMax) {
        return 100.0;
    }

    // Below the preferred range.
    if ($value < $preferredMin) {
        return 100 * ($value - $minimum)
            / ($preferredMin - $minimum);
    }

    // Above the preferred range.
    return 100 * ($maximum - $value)
        / ($maximum - $preferredMax);
}


/**
 * Calculate environmental suitability scores for one room.
 *
 * Each profile contains:
 * [minimum, preferredMin, preferredMax, maximum]
 *
 * Missing sensor values remain null.
 */
function scoreRoomSensors(
    array $room,
    array $profiles
): array {
    $criteria = [
        'temperature',
        'humidity',
        'co2',
        'light',
        'noise'
    ];

    $scores = [];

    foreach ($criteria as $criterion) {
        if (!array_key_exists($criterion, $profiles)) {
            throw new InvalidArgumentException(
                "Missing profile for: $criterion"
            );
        }

        if (
            !array_key_exists($criterion, $room) ||
            $room[$criterion] === null
        ) {
            $scores[$criterion] = null;
            continue;
        }

        if (!is_numeric($room[$criterion])) {
            throw new InvalidArgumentException(
                "Invalid sensor value for: $criterion"
            );
        }

        if (in_array($criterion, ['co2', 'noise'], true)) {
            $scores[$criterion] = scoreLowerIsBetter(
                (float) $room[$criterion],
                ...$profiles[$criterion]
            );
        
        } else {
            $scores[$criterion] = scoreSensorValue(
                (float) $room[$criterion],
                ...$profiles[$criterion]
            );
        }
    } // Closes the foreach loop

    return $scores;
} // Closes the scoreRoomSensors function



/**
 * Return the names of environmental criteria
 * with missing suitability scores.
 */
function missingRoomScores(array $scores): array
{
    $missing = [];

    foreach ([
        'temperature',
        'humidity',
        'co2',
        'light',
        'noise'
    ] as $criterion) {
        if (
            !array_key_exists($criterion, $scores) ||
            $scores[$criterion] === null
        ) {
            $missing[] = $criterion;
        }
    }

    return $missing;
}


/**
 * Score criteria where lower readings are better, such as CO2 and noise
 * Returns a suitability score between 0 and 100
 */
function scoreLowerIsBetter(
    float $value,
    float $preferredMaximum,
    float $maximum
): float {
    if (
        !is_finite($value) ||
        !is_finite($preferredMaximum) ||
        !is_finite($maximum) ||
        $preferredMaximum >= $maximum
    ) {
        throw new InvalidArgumentException(
            'Invalid lower-is-better profile.'
        );
    }

    if ($value <= $preferredMaximum) {
        return 100.0;
    }

    if ($value >= $maximum) {
        return 0.0;
    }

    return 100 * ($maximum - $value)
        / ($maximum - $preferredMaximum);
}


/**
 * Check whether a room has all five environmental
 * suitability scores needed for ranking.
 */
function roomHasCompleteScores(array $scores): bool
{
    return missingRoomScores($scores) === [];
}
