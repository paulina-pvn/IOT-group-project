<?php

/**
 * Criteria, default Saaty comparisons, and regulation trapezoids.
 * The numbers and sources are recorded in project-deliverable/criteria/default-profiles.md.
 */

const AHP_GROUPS = [
    'air' => [
        'label' => 'Air quality',
        'criteria' => ['co2', 'voc', 'pm25', 'pm10'],
    ],
    'thermal' => [
        'label' => 'Thermal comfort',
        'criteria' => ['temperature', 'humidity'],
    ],
    'acoustic' => [
        'label' => 'Acoustic comfort',
        'criteria' => ['sound'],
    ],
    'visual' => [
        'label' => 'Visual comfort',
        'criteria' => ['light'],
    ],
];

const AHP_CRITERIA = [
    'temperature' => ['label' => 'Temperature', 'unit' => '°C', 'group' => 'thermal'],
    'humidity' => ['label' => 'Humidity', 'unit' => '%', 'group' => 'thermal'],
    'co2' => ['label' => 'CO₂', 'unit' => 'ppm', 'group' => 'air'],
    'voc' => ['label' => 'VOC', 'unit' => 'µg/m³ scale', 'group' => 'air'],
    'pm25' => ['label' => 'PM2.5', 'unit' => 'µg/m³', 'group' => 'air'],
    'pm10' => ['label' => 'PM10', 'unit' => 'µg/m³', 'group' => 'air'],
    'sound' => ['label' => 'Sound', 'unit' => 'dB', 'group' => 'acoustic'],
    'light' => ['label' => 'Light', 'unit' => 'lux', 'group' => 'visual'],
];

const AHP_PAIRS = [
    ['air', 'thermal'],
    ['air', 'acoustic'],
    ['air', 'visual'],
    ['thermal', 'acoustic'],
    ['thermal', 'visual'],
    ['acoustic', 'visual'],
];

function ahp_pair_key(string $left, string $right): string
{
    return $left . '|' . $right;
}

function ahp_pair_field(string $left, string $right): string
{
    return 'c_' . $left . '_' . $right;
}

/** How many times the first group is more important than the second. */
function default_comparisons(): array
{
    return [
        'air|thermal' => 1.0,
        'air|acoustic' => 3.0,
        'air|visual' => 3.0,
        'thermal|acoustic' => 3.0,
        'thermal|visual' => 3.0,
        'acoustic|visual' => 1.0,
    ];
}

function default_comparison_tokens(): array
{
    $tokens = [];
    foreach (default_comparisons() as $key => $value) {
        $tokens[$key] = (string) (int) $value;
    }

    return $tokens;
}

function default_profiles(): array
{
    return [
        'temperature' => ['lower' => 19.0, 'optimum_low' => 20.0, 'optimum_high' => 24.0, 'upper' => 25.0],
        'humidity' => ['lower' => 20.0, 'optimum_low' => 25.0, 'optimum_high' => 60.0, 'upper' => 70.0],
        'co2' => ['lower' => 0.0, 'optimum_low' => 0.0, 'optimum_high' => 950.0, 'upper' => 1750.0],
        'voc' => ['lower' => 0.0, 'optimum_low' => 0.0, 'optimum_high' => 300.0, 'upper' => 1000.0],
        'pm25' => ['lower' => 0.0, 'optimum_low' => 0.0, 'optimum_high' => 15.0, 'upper' => 75.0],
        'pm10' => ['lower' => 0.0, 'optimum_low' => 0.0, 'optimum_high' => 45.0, 'upper' => 150.0],
        'sound' => ['lower' => 0.0, 'optimum_low' => 0.0, 'optimum_high' => 35.0, 'upper' => 55.0],
        'light' => ['lower' => 200.0, 'optimum_low' => 300.0, 'optimum_high' => 500.0, 'upper' => 1000.0],
    ];
}

function profile_field(string $criterion, string $point): string
{
    return 'p_' . $criterion . '_' . $point;
}

/**
 * @param array<string, mixed> $query
 * @return array{profiles: array<string, array<string, float>>, error: ?string, form: array<string, array<string, string>>}
 */
function profiles_from_query(array $query): array
{
    $defaults = default_profiles();
    $profiles = [];
    $form = [];
    $error = null;

    foreach (AHP_CRITERIA as $criterion => $info) {
        $points = [];
        $formPoints = [];

        foreach (['lower', 'optimum_low', 'optimum_high', 'upper'] as $point) {
            $field = profile_field($criterion, $point);
            $defaultText = format_profile_number($defaults[$criterion][$point]);

            if (!array_key_exists($field, $query) || trim((string) $query[$field]) === '') {
                if (array_key_exists($field, $query)) {
                    $error ??= $info['label'] . ' needs all four profile points.';
                    $formPoints[$point] = '';
                    continue;
                }

                $points[$point] = $defaults[$criterion][$point];
                $formPoints[$point] = $defaultText;
                continue;
            }

            $raw = trim((string) $query[$field]);
            $formPoints[$point] = $raw;

            if (!is_numeric($raw)) {
                $error ??= $info['label'] . ' profile points must be numbers.';
                continue;
            }

            $points[$point] = (float) $raw;
        }

        if ($error === null) {
            $ordered = $points['lower'] <= $points['optimum_low']
                && $points['optimum_low'] <= $points['optimum_high']
                && $points['optimum_high'] <= $points['upper'];

            if (!$ordered) {
                $error = $info['label'] . ': set the lower limit, the start of the optimum, the end of the optimum, and the upper limit in that order.';
            }
        }

        if (count($points) === 4) {
            $profiles[$criterion] = $points;
        }

        $form[$criterion] = $formPoints;
    }

    if ($error !== null) {
        $profiles = $defaults;
    }

    return [
        'profiles' => $profiles,
        'error' => $error,
        'form' => $form,
    ];
}

function format_profile_number(float $value): string
{
    $formatted = number_format($value, 4, '.', '');
    $formatted = rtrim(rtrim($formatted, '0'), '.');

    return $formatted === '' ? '0' : $formatted;
}
