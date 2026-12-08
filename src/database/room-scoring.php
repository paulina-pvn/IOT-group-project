<?php

// Temporary demonstration scoring algorithm.
// This will eventually be replaced by the AHP decision engine.

function demoScore($room, $preference = 'balanced') {
    $score = 100;

    $score -= abs($room['temperature'] - 22) * 5;
    $score -= abs($room['humidity'] - 45) * 0.3;
    $score -= max(0, $room['co2'] - 600) / 50;
    $score -= abs($room['light'] - 450) / 30;
    $score -= max(0, $room['noise'] - 35) * 0.5;

    if ($preference === 'quiet') {
        $score -= max(0, $room['noise'] - 35) * 2;
    }

    if ($preference === 'air') {
        $score -= max(0, $room['co2'] - 600) / 20;
    }

    return round(max(0, min(100, $score)));
}