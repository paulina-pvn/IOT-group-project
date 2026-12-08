
<?php

// Filter rooms by minimum capacity and required equipment.
function filterRooms($rooms, $capacity, $needsProjector, $needsComputers) {
    $results = [];

    foreach ($rooms as $room) {
        if ($room['capacity'] < $capacity) {
            continue;
        }

        if ($needsProjector && !$room['projector']) {
            continue;
        }

        if ($needsComputers && !$room['computers']) {
            continue;
        }

        $results[] = $room;
    }

    return $results;
}
