
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Temporary sample rooms for MVP development.
// These are fictional values, not real sensor readings.
$databaseError = null;

$rooms = [
    [
        'name' => 'Room A',
        'capacity' => 20,
        'projector' => true,
        'computers' => false,
        'temperature' => 22,
        'humidity' => 45,
        'co2' => 550,
        'light' => 450,
        'noise' => 35,
    ],
    [
        'name' => 'Room B',
        'capacity' => 35,
        'projector' => true,
        'computers' => true,
        'temperature' => 23,
        'humidity' => 48,
        'co2' => 650,
        'light' => 420,
        'noise' => 38,
    ],
    [
        'name' => 'Room C',
        'capacity' => 50,
        'projector' => false,
        'computers' => true,
        'temperature' => 25,
        'humidity' => 55,
        'co2' => 900,
        'light' => 380,
        'noise' => 45,
    ],
];

// Simple illustrative score for testing the interface.
// The final AHP decision engine will replace this.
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

$capacity = max(0, (int) ($_GET['capacity'] ?? 0));
$needsProjector = isset($_GET['projector']);
$needsComputers = isset($_GET['computers']);
$comfortPreference = $_GET['comfort'] ?? 'balanced';

$allowedPreferences = ['balanced', 'quiet', 'air'];

if (!in_array($comfortPreference, $allowedPreferences, true)) {
    $comfortPreference = 'balanced';
}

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

    $room['score'] = demoScore($room, $comfortPreference);
    $results[] = $room;
}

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
            Showing fictional sample data for MVP testing.
            Scores use a demo formula, not the final AHP algorithm.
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
