<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require dirname(__DIR__) . '/ranking/ahp.php';
require dirname(__DIR__) . '/ranking/score.php';
require dirname(__DIR__) . '/database/room-averages.php';

$capacity = max(0, (int) ($_GET['capacity'] ?? 0));
$needsProjector = isset($_GET['projector']);
$needsComputers = isset($_GET['computers']);
$needsRobots = isset($_GET['robots']);

$comparisonInput = comparisons_from_query($_GET);
$profileInput = profiles_from_query($_GET);
$ahp = $comparisonInput['error'] === null
    ? ahp_from_comparisons($comparisonInput['comparisons'])
    : ['ok' => false, 'accepted' => false, 'error' => $comparisonInput['error']];

$databaseError = null;
$referenceLabel = null;
$results = [];
$canRank = $comparisonInput['error'] === null
    && $profileInput['error'] === null
    && $ahp['ok']
    && $ahp['accepted'];

if ($canRank) {
    try {
        $loaded = load_room_averages();
        if ($loaded['reference'] !== null) {
            $reference = new DateTimeImmutable($loaded['reference']);
            $referenceLabel = $reference->setTimezone(new DateTimeZone('UTC'))->format('j M Y, H:i') . ' UTC';
        }

        $eligible = array_values(array_filter(
            $loaded['rooms'],
            function (array $room) use ($capacity, $needsProjector, $needsComputers, $needsRobots): bool {
                return room_matches_facilities(
                    $room,
                    $capacity,
                    $needsProjector,
                    $needsComputers,
                    $needsRobots
                );
            }
        ));

        $results = rank_rooms($eligible, $ahp['criterion_weights'], $profileInput['profiles']);
    } catch (RuntimeException $exception) {
        $databaseError = $exception->getMessage();
    }
}

function format_measurement(?float $value, string $criterion): string
{
    if ($value === null) {
        return 'No data';
    }

    $decimals = in_array($criterion, ['co2', 'light'], true) ? 0 : 1;

    return number_format($value, $decimals, '.', '');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        Filter by equipment, say which comfort groups matter more, and compare the rooms.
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
            <input type="checkbox" name="projector" <?= $needsProjector ? 'checked' : '' ?>>
            Projector required
        </label>

        <label class="checkbox-label">
            <input type="checkbox" name="computers" <?= $needsComputers ? 'checked' : '' ?>>
            Computers required
        </label>

        <label class="checkbox-label">
            <input type="checkbox" name="robots" <?= $needsRobots ? 'checked' : '' ?>>
            Robots required
        </label>

        <h2 class="form-section">What matters more</h2>
        <p class="field-help">
            For each pair, choose a point on the scale.
            A point closer to a name means that group matters more. The middle, 1, means they matter the same.
        </p>

        <ol class="questions">
            <?php foreach (AHP_PAIRS as [$left, $right]): ?>
                <?php
                $field = ahp_pair_field($left, $right);
                $selected = $comparisonInput['tokens'][ahp_pair_key($left, $right)];
                $leftLabel = AHP_GROUPS[$left]['label'];
                $rightLabel = AHP_GROUPS[$right]['label'];
                $points = [];
                for ($times = 9; $times >= 2; $times--) {
                    $points[] = ['value' => (string) $times, 'number' => (string) $times, 'side' => 'left'];
                }
                $points[] = ['value' => '1', 'number' => '1', 'side' => 'equal'];
                for ($times = 2; $times <= 9; $times++) {
                    $points[] = ['value' => '1/' . $times, 'number' => (string) $times, 'side' => 'right'];
                }
                ?>
                <li class="question">
                    <div class="scale-names">
                        <span><?= htmlspecialchars($leftLabel) ?></span>
                        <span><?= htmlspecialchars($rightLabel) ?></span>
                    </div>
                    <div class="scale-points">
                        <?php foreach ($points as $point): ?>
                            <label class="scale-point <?= $point['side'] ?>">
                                <input
                                    type="radio"
                                    name="<?= htmlspecialchars($field) ?>"
                                    value="<?= htmlspecialchars($point['value']) ?>"
                                    <?= $selected === $point['value'] ? 'checked' : '' ?>
                                    aria-label="<?= htmlspecialchars(
                                        $point['side'] === 'equal'
                                            ? $leftLabel . ' and ' . $rightLabel . ' are equal'
                                            : ($point['side'] === 'left'
                                                ? $leftLabel . ' matters ' . $point['number'] . ' times more than ' . $rightLabel
                                                : $rightLabel . ' matters ' . $point['number'] . ' times more than ' . $leftLabel)
                                    ) ?>"
                                >
                                <span><?= $point['number'] ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if ($ahp['ok'] && $ahp['accepted']): ?>
            <p class="weights-line">
                <?php
                $weightParts = [];
                foreach (AHP_GROUPS as $group => $info) {
                    $weightParts[] = htmlspecialchars($info['label'])
                        . ' '
                        . number_format($ahp['group_weights'][$group] * 100, 1)
                        . '%';
                }
                echo implode(' · ', $weightParts)
                    . '. Consistency ratio '
                    . number_format($ahp['consistency_ratio'], 3)
                    . '.';
                ?>
            </p>
        <?php endif; ?>

        <details class="profile-editor">
            <summary>Desired profiles</summary>
            <p class="field-help">
                Compliance is 1 between the two optimum points and 0 outside the outer limits.
                The numbers already filled in are the regulation defaults.
            </p>
            <div class="profile-head">
                <span>Measure</span>
                <span>Lower</span>
                <span>Optimum from</span>
                <span>Optimum to</span>
                <span>Upper</span>
            </div>
            <?php foreach (AHP_CRITERIA as $criterion => $info): ?>
                <div class="profile-row">
                    <span><?= htmlspecialchars($info['label']) ?> (<?= htmlspecialchars($info['unit']) ?>)</span>
                    <?php foreach (['lower', 'optimum_low', 'optimum_high', 'upper'] as $point): ?>
                        <input
                            type="number"
                            step="any"
                            name="<?= htmlspecialchars(profile_field($criterion, $point)) ?>"
                            aria-label="<?= htmlspecialchars($info['label'] . ' ' . str_replace('_', ' ', $point)) ?>"
                            value="<?= htmlspecialchars($profileInput['form'][$criterion][$point]) ?>"
                        >
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </details>

        <button type="submit" class="primary-button">
            Find Rooms
        </button>

        <a href="find-room.php" class="reset-link">
            Reset filters
        </a>
    </form>

    <section class="room-results">
        <h2>Recommended rooms</h2>

        <?php if ($comparisonInput['error'] !== null): ?>
            <div class="warning-notice">
                <p><?= htmlspecialchars($comparisonInput['error']) ?></p>
            </div>
        <?php elseif ($ahp['ok'] && !$ahp['accepted']): ?>
            <div class="warning-notice">
                <p>
                    These comparisons contradict each other
                    (consistency ratio <?= number_format($ahp['consistency_ratio'], 3) ?>).
                    The least consistent pair is
                    <?= htmlspecialchars(AHP_GROUPS[$ahp['most_inconsistent_pair']['left']]['label']) ?>
                    versus
                    <?= htmlspecialchars(AHP_GROUPS[$ahp['most_inconsistent_pair']['right']]['label']) ?>.
                    The ranking stays hidden until the comparisons agree.
                </p>
            </div>
        <?php endif; ?>

        <?php if ($profileInput['error'] !== null): ?>
            <div class="warning-notice">
                <p><?= htmlspecialchars($profileInput['error']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($databaseError !== null): ?>
            <div class="empty-results">
                <h3>Database unavailable</h3>
                <p><?= htmlspecialchars($databaseError) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($canRank && $databaseError === null): ?>
            <p class="demo-notice">
                Scores are AHP compliance, from 0 to 100.
                Each number is the average over the 30 minutes before
                <?= $referenceLabel !== null ? htmlspecialchars($referenceLabel) : 'the latest stored reading' ?>.
                Equipment only decides which rooms qualify.
            </p>

            <p class="results-count">
                <?= count($results) ?> matching room(s)
            </p>

            <?php if ($results === []): ?>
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
                                <?php if ($room['rank'] !== null): ?>
                                    <?= $room['rank'] ?>.
                                <?php endif; ?>
                                <?= htmlspecialchars($room['name']) ?>
                            </h3>
                            <span class="score">
                                <?php if ($room['score'] === null): ?>
                                    No score
                                <?php else: ?>
                                    <?= number_format($room['score'] * 100, 1) ?>/100
                                <?php endif; ?>
                            </span>
                        </div>

                        <p class="capacity">
                            Capacity: <?= $room['capacity'] ?> people
                        </p>

                        <?php if ($room['missing'] !== []): ?>
                            <p class="missing-note">
                                No data:
                                <?php
                                $missingLabels = [];
                                foreach ($room['missing'] as $criterion) {
                                    $missingLabels[] = AHP_CRITERIA[$criterion]['label'];
                                }
                                echo htmlspecialchars(implode(', ', $missingLabels));
                                ?>
                            </p>
                        <?php endif; ?>

                        <div class="sensor-grid">
                            <?php foreach (AHP_CRITERIA as $criterion => $info): ?>
                                <div>
                                    <small><?= htmlspecialchars($info['label']) ?></small>
                                    <strong>
                                        <?php if ($room['values'][$criterion] === null): ?>
                                            No data
                                        <?php else: ?>
                                            <?= format_measurement($room['values'][$criterion], $criterion) ?>
                                            <?= htmlspecialchars($info['unit']) ?>
                                        <?php endif; ?>
                                    </strong>
                                    <?php if (isset($room['compliance'][$criterion])): ?>
                                        <span class="compliance">
                                            <?= number_format($room['compliance'][$criterion] * 100, 0) ?>% fit
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="facilities">
                            <span>Projector: <?= $room['projector'] ? 'Yes' : 'No' ?></span>
                            <span>Computers: <?= $room['computers'] ? $room['computer_count'] : 'No' ?></span>
                            <span>Robots: <?= $room['robots'] > 0 ? $room['robots'] : 'No' ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<footer>
    <p>ComfortRoom — IoT Group Project</p>
</footer>

</body>
</html>
