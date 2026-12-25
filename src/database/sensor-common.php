<?php

require_once dirname(__DIR__) . '/db.php';

/**
 * Physical operating ranges for the Grove / kit sensors (use case 13).
 * A value outside its range is rejected and logged; other quantities still store.
 */
const SENSOR_PHYSICAL_RANGES = [
    'temperature' => ['min' => -40.0, 'max' => 85.0, 'unit' => '°C'],
    'humidity' => ['min' => 0.0, 'max' => 100.0, 'unit' => '%'],
    'co2' => ['min' => 0.0, 'max' => 10000.0, 'unit' => 'ppm'],
    'light' => ['min' => 0.0, 'max' => 100000.0, 'unit' => 'lux'],
    'sound' => ['min' => 0.0, 'max' => 120.0, 'unit' => 'dB'],
    'voc' => ['min' => 0.0, 'max' => 60000.0, 'unit' => 'ppb'],
    'pm25' => ['min' => 0.0, 'max' => 1000.0, 'unit' => 'µg/m³'],
    'pm10' => ['min' => 0.0, 'max' => 1000.0, 'unit' => 'µg/m³'],
];

/** Maximum period length for reading history queries (use case 9). */
const SENSOR_READING_MAX_PERIOD_DAYS = 31;

/**
 * How far ahead of wall-clock UTC a live reading may be.
 * Protects the reference time (latest measurement) from a clock skew on the Pi.
 */
const SENSOR_READING_MAX_FUTURE_SKEW_SECONDS = 300;

function normalize_measured_at(string|DateTimeInterface $measuredAt): string
{
    $utc = new DateTimeZone('UTC');

    if ($measuredAt instanceof DateTimeInterface) {
        $date = DateTimeImmutable::createFromInterface($measuredAt)->setTimezone($utc);
    } else {
        $measuredAt = trim($measuredAt);
        if ($measuredAt === '') {
            throw new InvalidArgumentException('Measurement timestamp is required.');
        }

        try {
            $date = new DateTimeImmutable($measuredAt, $utc);
        } catch (Exception $exception) {
            throw new InvalidArgumentException('Measurement timestamp is invalid.', 0, $exception);
        }

        $date = $date->setTimezone($utc);
    }

    return $date->format('Y-m-d\TH:i:s.uP');
}

/**
 * Reject live readings whose timestamp is more than a few minutes ahead of now.
 * Historical import / period queries must not call this.
 */
function assert_measured_at_not_in_future(string $timestamp): void
{
    $measured = new DateTimeImmutable($timestamp);
    $limit = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
        ->modify('+' . SENSOR_READING_MAX_FUTURE_SKEW_SECONDS . ' seconds');

    if ($measured > $limit) {
        throw new InvalidArgumentException(
            'Measurement timestamp is too far in the future.'
        );
    }
}

/**
 * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
 */
function normalize_period(
    string|DateTimeInterface $periodStart,
    string|DateTimeInterface $periodEnd,
    int $maxDays = SENSOR_READING_MAX_PERIOD_DAYS
): array {
    $start = new DateTimeImmutable(normalize_measured_at($periodStart));
    $end = new DateTimeImmutable(normalize_measured_at($periodEnd));

    if ($end < $start) {
        throw new InvalidArgumentException('Period end must not be earlier than period start.');
    }

    $limit = $start->modify("+{$maxDays} days");
    if ($end > $limit) {
        throw new InvalidArgumentException(
            "Period is too long; maximum is {$maxDays} days."
        );
    }

    return [$start, $end];
}

function assert_sensor_room_exists(string $roomName): void
{
    $rows = db_rows(
        'SELECT 1 AS ok FROM sensor_rooms WHERE name = $1 LIMIT 1',
        [$roomName]
    );

    if ($rows === []) {
        throw new InvalidArgumentException("Unknown room: {$roomName}");
    }
}

function normalize_room_name(string $roomName): string
{
    $roomName = trim($roomName);
    if ($roomName === '') {
        throw new InvalidArgumentException('Room name is required.');
    }

    return $roomName;
}

/**
 * @param list<string>|null $quantities
 * @return list<string>
 */
function normalize_quantities(?array $quantities): array
{
    $all = array_keys(SENSOR_PHYSICAL_RANGES);

    if ($quantities === null || $quantities === []) {
        return $all;
    }

    $selected = [];
    foreach ($quantities as $quantity) {
        if (!is_string($quantity) || !isset(SENSOR_PHYSICAL_RANGES[$quantity])) {
            $label = is_scalar($quantity)
                ? (string) $quantity
                : gettype($quantity);
            throw new InvalidArgumentException("Unknown quantity: {$label}");
        }
        if (!in_array($quantity, $selected, true)) {
            $selected[] = $quantity;
        }
    }

    return $selected;
}
