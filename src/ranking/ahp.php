<?php

require_once __DIR__ . '/profiles.php';

/** Saaty random index. Comparisons are refused when CR is above 0.1. */
const AHP_RANDOM_INDEX = [
    1 => 0.0,
    2 => 0.0,
    3 => 0.58,
    4 => 0.90,
    5 => 1.12,
    6 => 1.24,
    7 => 1.32,
    8 => 1.41,
    9 => 1.45,
    10 => 1.49,
];

const AHP_CONSISTENCY_LIMIT = 0.1;

function saaty_to_float(string $token): ?float
{
    $token = trim($token);

    if (preg_match('/^[1-9]$/', $token) === 1) {
        return (float) $token;
    }

    if (preg_match('#^1/([2-9])$#', $token, $matches) === 1) {
        return 1.0 / (int) $matches[1];
    }

    return null;
}

/**
 * @param array<int, array<int, float>> $matrix
 * @param list<string> $labels
 * @return array{
 *   weights: list<float>,
 *   lambda_max: float,
 *   consistency_ratio: float,
 *   most_inconsistent_pair: ?array{left: string, right: string, judged: float, implied: float}
 * }
 */
function ahp_principal(array $matrix, array $labels): array
{
    $size = count($matrix);

    if ($size < 1 || count($labels) !== $size) {
        throw new InvalidArgumentException('AHP matrix labels do not match the matrix.');
    }

    foreach ($matrix as $row) {
        if (count($row) !== $size) {
            throw new InvalidArgumentException('AHP matrix must be square.');
        }

        foreach ($row as $value) {
            if ($value <= 0) {
                throw new InvalidArgumentException('AHP matrix entries must be positive.');
            }
        }
    }

    $weights = array_fill(0, $size, 1.0 / $size);

    for ($iteration = 0; $iteration < 80; $iteration++) {
        $next = [];

        for ($rowIndex = 0; $rowIndex < $size; $rowIndex++) {
            $sum = 0.0;
            for ($column = 0; $column < $size; $column++) {
                $sum += $matrix[$rowIndex][$column] * $weights[$column];
            }
            $next[] = $sum;
        }

        $total = array_sum($next);
        if ($total <= 0) {
            throw new InvalidArgumentException('AHP matrix has no positive weight.');
        }

        foreach ($next as $index => $value) {
            $next[$index] = $value / $total;
        }

        $weights = $next;
    }

    $lambdaTotal = 0.0;
    for ($rowIndex = 0; $rowIndex < $size; $rowIndex++) {
        $sum = 0.0;
        for ($column = 0; $column < $size; $column++) {
            $sum += $matrix[$rowIndex][$column] * $weights[$column];
        }
        $lambdaTotal += $sum / $weights[$rowIndex];
    }

    $lambda = $lambdaTotal / $size;
    $consistencyRatio = 0.0;

    if ($size >= 3) {
        $consistencyIndex = ($lambda - $size) / ($size - 1);
        $randomIndex = AHP_RANDOM_INDEX[$size] ?? null;
        if ($randomIndex === null || $randomIndex == 0.0) {
            throw new InvalidArgumentException('No random index for this number of criteria groups.');
        }
        $consistencyRatio = $consistencyIndex / $randomIndex;
    }

    if ($consistencyRatio < 0) {
        $consistencyRatio = 0.0;
    }

    return [
        'weights' => $weights,
        'lambda_max' => $lambda,
        'consistency_ratio' => $consistencyRatio,
        'most_inconsistent_pair' => most_inconsistent_pair($matrix, $weights, $labels),
    ];
}

/**
 * @param array<int, array<int, float>> $matrix
 * @param list<float> $weights
 * @param list<string> $labels
 * @return ?array{left: string, right: string, judged: float, implied: float}
 */
function most_inconsistent_pair(array $matrix, array $weights, array $labels): ?array
{
    $best = null;
    $bestDeviation = -1.0;
    $size = count($matrix);

    for ($left = 0; $left < $size; $left++) {
        for ($right = $left + 1; $right < $size; $right++) {
            $implied = $weights[$left] / $weights[$right];
            $deviation = abs(log($matrix[$left][$right]) - log($implied));

            if ($deviation > $bestDeviation + 1e-12) {
                $bestDeviation = $deviation;
                $best = [
                    'left' => $labels[$left],
                    'right' => $labels[$right],
                    'judged' => $matrix[$left][$right],
                    'implied' => $implied,
                ];
            }
        }
    }

    return $best;
}

/**
 * @param array<string, float> $comparisons pair key => times the first group outweighs the second
 * @return array<string, mixed>
 */
function ahp_from_comparisons(array $comparisons): array
{
    $labels = array_keys(AHP_GROUPS);
    $index = array_flip($labels);
    $size = count($labels);
    $matrix = array_fill(0, $size, array_fill(0, $size, 1.0));

    foreach (AHP_PAIRS as [$left, $right]) {
        $key = ahp_pair_key($left, $right);
        if (!isset($comparisons[$key]) || $comparisons[$key] <= 0) {
            return [
                'ok' => false,
                'error' => 'Each pair of groups needs a Saaty comparison from 1 to 9.',
            ];
        }

        $value = (float) $comparisons[$key];
        $matrix[$index[$left]][$index[$right]] = $value;
        $matrix[$index[$right]][$index[$left]] = 1.0 / $value;
    }

    $principal = ahp_principal($matrix, $labels);
    $groupWeights = [];
    foreach ($labels as $position => $label) {
        $groupWeights[$label] = $principal['weights'][$position];
    }

    $accepted = $principal['consistency_ratio'] <= AHP_CONSISTENCY_LIMIT + 1e-9;

    return [
        'ok' => true,
        'accepted' => $accepted,
        'consistency_ratio' => $principal['consistency_ratio'],
        'lambda_max' => $principal['lambda_max'],
        'group_weights' => $groupWeights,
        'criterion_weights' => split_group_weights($groupWeights),
        'most_inconsistent_pair' => $principal['most_inconsistent_pair'],
        'error' => $accepted
            ? null
            : 'These comparisons contradict each other. Change the least consistent pair and try again.',
    ];
}

/**
 * Direct group weights skip the consistency check. Each weight must be
 * zero or positive and the four weights must sum to 1.
 *
 * @param array<string, float> $groupWeights
 * @return array<string, mixed>
 */
function ahp_from_group_weights(array $groupWeights): array
{
    $weights = [];
    $sum = 0.0;

    foreach (array_keys(AHP_GROUPS) as $group) {
        if (!isset($groupWeights[$group]) || !is_numeric($groupWeights[$group]) || $groupWeights[$group] < 0) {
            return [
                'ok' => false,
                'error' => 'Each group weight must be zero or positive.',
            ];
        }

        $weights[$group] = (float) $groupWeights[$group];
        $sum += $weights[$group];
    }

    if (abs($sum - 1.0) > 1e-6) {
        return [
            'ok' => false,
            'error' => 'The four group weights must sum to 1.',
        ];
    }

    return [
        'ok' => true,
        'accepted' => true,
        'consistency_ratio' => null,
        'group_weights' => $weights,
        'criterion_weights' => split_group_weights($weights),
        'error' => null,
    ];
}

/**
 * @param array<string, float> $groupWeights
 * @return array<string, float>
 */
function split_group_weights(array $groupWeights): array
{
    $criterionWeights = [];

    foreach (AHP_GROUPS as $group => $info) {
        $share = $groupWeights[$group] / count($info['criteria']);
        foreach ($info['criteria'] as $criterion) {
            $criterionWeights[$criterion] = $share;
        }
    }

    return $criterionWeights;
}

/**
 * @param array<string, mixed> $query
 * @return array{comparisons: array<string, float>, tokens: array<string, string>, error: ?string}
 */
function comparisons_from_query(array $query): array
{
    $tokens = default_comparison_tokens();
    $comparisons = default_comparisons();
    $error = null;

    foreach (AHP_PAIRS as [$left, $right]) {
        $field = ahp_pair_field($left, $right);
        if (!array_key_exists($field, $query)) {
            continue;
        }

        $raw = trim((string) $query[$field]);
        $tokens[ahp_pair_key($left, $right)] = $raw;
        $value = saaty_to_float($raw);

        if ($value === null) {
            $error ??= 'Each comparison must be on the Saaty scale from 1 to 9.';
            continue;
        }

        $comparisons[ahp_pair_key($left, $right)] = $value;
    }

    return [
        'comparisons' => $comparisons,
        'tokens' => $tokens,
        'error' => $error,
    ];
}
