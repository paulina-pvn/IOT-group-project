
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Load room facilities and historical sensor data from Neon.
$databaseError = null;

require_once dirname(__DIR__) . '/database/get-rooms-with-readings.php';

try {
    $rooms = get_rooms_with_readings();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $databaseError = 'Unable to load room data. Please try again later.';
    $rooms = [];
}

require_once dirname(__DIR__) . '/database/room-scoring.php';

require_once dirname(__DIR__) . '/database/room-filtering.php';
// Simple illustrative score for testing the interface.
// The final AHP decision engine will replace this.

$capacity = max(0, (int) ($_GET['capacity'] ?? 0));
$needsProjector = isset($_GET['projector']);
$needsComputers = isset($_GET['computers']);
$comfortPreference = $_GET['comfort'] ?? 'balanced';

$allowedPreferences = ['balanced', 'quiet', 'air'];

if (!in_array($comfortPreference, $allowedPreferences, true)) {
    $comfortPreference = 'balanced';
}


$results = filterRooms(
    $rooms,
    $capacity,
    $needsProjector,
    $needsComputers
);

foreach ($results as &$room) {
    $room['score'] = demoScore($room, $comfortPreference);
}
unset($room);


usort($results, function ($a, $b) {
    return $b['score'] <=> $a['score'];
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Find a Room — ComfortRoom</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header>
    <nav>
        <h2>ComfortRoom</h2>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="find-room.php">Find a Room</a>
        </div>
    </nav>
</header>

<main class="room-page">

    <h1>Find your ideal room</h1>
    <p class="page-description">
        Choose your requirements and compare available rooms.
    </p>

    <form method="GET" class="room-filters">
        <h2>Room requirements</h2>

        <div class="filter-field">
            <label for="capacity">Minimum capacity</label>
            <input
                type="number"
                id="capacity"
                name="capacity"
                min="0"
                max="1000"
                value="<?= $capacity ?>"
            >
        </div>

        <label class="checkbox-label">
            <input
                type="checkbox"
                name="projector"
                <?= $needsProjector ? 'checked' : '' ?>
            >
            Projector required
        </label>

        <label class="checkbox-label">
            <input
                type="checkbox"
                name="computers"
                <?= $needsComputers ? 'checked' : '' ?>
            >
            Computers required
        </label>
        <div class="filter-field">
            <label for="comfort">Comfort preference</label>

            <select id="comfort" name="comfort">
                <option value="balanced"
                    <?= $comfortPreference === 'balanced' ? 'selected' : '' ?>>
            Balanced comfort
        </option>

        <option value="quiet"
            <?= $comfortPreference === 'quiet' ? 'selected' : '' ?>>
            Quiet environment
        </option>

        <option value="air"
            <?= $comfortPreference === 'air' ? 'selected' : '' ?>>
            Better air quality
        </option>
    </select>
</div>

        <button type="submit" class="primary-button">
            Find Rooms
        </button>

        <a href="find-room.php" class="reset-link">
            Reset filters
        </a>
    </form>

    <section class="room-results">
        <h2>Recommended rooms</h2>

        <?php if ($databaseError !== null): ?>
            <div class="empty-results">
                <h3>Database unavailable</h3>
                <p><?= htmlspecialchars($databaseError) ?></p>
            </div>
        <?php endif; ?>

        <p class="demo-notice">
            Showing historical sensor measurements from the Neon database
            (latest available readings: November 2024).
            These are not live sensor readings.
            Comfort scores currently use a demo formula, not the final AHP algorithm.
        </p>

        <p class="results-count">
            <?= count($results) ?> matching room(s)
        </p>

        <?php if (empty($results)): ?>
            <div class="empty-results">
                <h3>No matching rooms</h3>
                <p>Try changing your requirements.</p>
            </div>
        <?php endif; ?>

        <div class="room-grid">
            <?php foreach ($results as $room): ?>
                <article class="room-card">

                    <div class="room-card-header">
                        <h3>
                            <?= htmlspecialchars($room['name']) ?>
                        </h3>
                        <span class="score">
                            <?= $room['score'] ?>/100
                        </span>
                    </div>

                    <p class="capacity">
                        Capacity: <?= $room['capacity'] ?> people
                    </p>
                    <p class="recommendation-reason">
                        <?php if ($comfortPreference === 'quiet'): ?>
                            Ranked with extra emphasis on noise levels
                            (<?= $room['noise'] ?> dB).
                        <?php elseif ($comfortPreference === 'air'): ?>
                            Ranked with extra emphasis on air quality
                            (CO₂: <?= $room['co2'] ?> ppm).
                        <?php else: ?>
                            Ranked based on overall environmental comfort.
                        <?php endif; ?>
                    </p>

                    <div class="sensor-grid">
                        <div>
                            <small>Temperature</small>
                            <strong>
                                <?= $room['temperature'] ?> °C
                            </strong>
                        </div>

                        <div>
                            <small>Humidity</small>
                            <strong>
                                <?= $room['humidity'] ?>%
                            </strong>
                        </div>

                        <div>
                            <small>CO₂</small>
                            <strong>
                                <?= $room['co2'] ?> ppm
                            </strong>
                        </div>

                        <div>
                            <small>Light</small>
                            <strong>
                                <?= $room['light'] ?> lux
                            </strong>
                        </div>

                        <div>
                            <small>Noise</small>
                            <strong>
                                <?= $room['noise'] ?> dB
                            </strong>
                        </div>
                    </div>

                    <div class="facilities">
                        <span>
                            Projector:
                            <?= $room['projector'] ? 'Yes' : 'No' ?>
                        </span>
                        <span>
                            Computers:
                            <?= $room['computers'] ? 'Yes' : 'No' ?>
                        </span>
                    </div>

                </article>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<footer>
    <p>ComfortRoom — IoT Group Project</p>
</footer>

</body>
</html>
