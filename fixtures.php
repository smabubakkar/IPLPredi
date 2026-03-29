<?php
require_once 'config.php';
require_once 'layout.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

// Handle prediction submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['predict'])) {
    $fixtureId = (int)$_POST['fixture_id'];
    $prediction = trim($_POST['predicted_winner']);

    // Validate fixture exists and no result yet
    $stmt = $db->prepare("SELECT * FROM fixtures WHERE id = ? AND result IS NULL");
    $stmt->execute([$fixtureId]);
    $fixture = $stmt->fetch();

    // Check not already predicted
    $existing = $db->prepare("SELECT id FROM predictions WHERE user_id = ? AND fixture_id = ?");
    $existing->execute([$userId, $fixtureId]);

    if (!$fixture) {
        flash('error', 'Match not found or result already updated.');
    } elseif ($existing->fetch()) {
        flash('error', 'You have already made a prediction for this match.');
    } elseif (!in_array($prediction, [$fixture['team1'], $fixture['team2']])) {
        flash('error', 'Invalid team selection.');
    } else {
        $insert = $db->prepare("INSERT INTO predictions (user_id, fixture_id, predicted_winner) VALUES (?, ?, ?)");
        $insert->execute([$userId, $fixtureId, $prediction]);
        flash('success', 'Prediction saved! Good luck 🤞');
    }

    header('Location: fixtures.php');
    exit;
}

// Get all fixtures with user's prediction
$stmt = $db->prepare("
    SELECT f.*, p.predicted_winner,
           (SELECT COUNT(*) FROM predictions WHERE fixture_id = f.id) as total_predictions
    FROM fixtures f
    LEFT JOIN predictions p ON p.fixture_id = f.id AND p.user_id = ?
    ORDER BY f.match_date ASC, f.match_time ASC
");
$stmt->execute([$userId]);
$fixtures = $stmt->fetchAll();

// Group by date
$grouped = [];
foreach ($fixtures as $f) {
    $grouped[$f['match_date']][] = $f;
}

pageHeader('Fixtures');
?>

<div class="page-header">
    <div class="page-title">FIXTURES</div>
    <div class="page-subtitle">Select the winning team for each match</div>
</div>

<?php if (empty($fixtures)): ?>
<div class="card" style="text-align:center;padding:60px;color:var(--muted);">
    <div style="font-size:48px;margin-bottom:16px;">📅</div>
    <div style="font-size:18px;font-weight:600;margin-bottom:8px;">No fixtures uploaded yet</div>
    <div style="font-size:14px;">Admin will upload the IPL schedule soon.</div>
</div>
<?php else: ?>

<?php foreach ($grouped as $date => $matches): ?>
<div style="margin-bottom:32px;">
    <div style="font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--muted);margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid var(--border);">
        <?= date('l, d F Y', strtotime($date)) ?>
    </div>

    <div style="display:grid;gap:16px;">
    <?php foreach ($matches as $m): ?>
    <?php
        $hasResult = $m['result'] !== null;
        $hasPredicted = $m['predicted_winner'] !== null;
        $resultIsWin = $hasResult && $m['result'] !== 'NR';
    ?>
    <div class="match-card" id="match-<?= $m['id'] ?>">
        <!-- Match Header -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div>
                <span style="font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);">
                    Match #<?= $m['match_number'] ?>
                </span>
                <?php if ($m['venue']): ?>
                <span style="font-size:11px;color:var(--muted);margin-left:10px;">📍 <?= htmlspecialchars($m['venue']) ?></span>
                <?php endif; ?>
            </div>
            <div style="font-size:13px;font-weight:600;color:var(--muted);">
                <?= date('g:i A', strtotime($m['match_time'])) ?>
            </div>
        </div>

        <!-- Teams + Prediction -->
        <div style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:16px;">
            <!-- Team 1 -->
            <div style="text-align:center;">
                <div style="font-family:var(--font-display);font-size:36px;letter-spacing:1px;color:<?= getTeamColor($m['team1']) ?>;margin-bottom:4px;">
                    <?= getTeamShort($m['team1']) ?>
                </div>
                <div style="font-size:13px;font-weight:600;color:var(--text);"><?= htmlspecialchars($m['team1']) ?></div>
            </div>

            <div style="text-align:center;">
                <div style="font-family:var(--font-display);font-size:20px;color:var(--muted);">VS</div>
            </div>

            <!-- Team 2 -->
            <div style="text-align:center;">
                <div style="font-family:var(--font-display);font-size:36px;letter-spacing:1px;color:<?= getTeamColor($m['team2']) ?>;margin-bottom:4px;">
                    <?= getTeamShort($m['team2']) ?>
                </div>
                <div style="font-size:13px;font-weight:600;color:var(--text);"><?= htmlspecialchars($m['team2']) ?></div>
            </div>
        </div>

        <!-- Divider -->
        <div style="height:1px;background:var(--border);margin:16px 0;"></div>

        <!-- Bottom row: prediction / result -->
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
            <?php if ($hasResult): ?>
                <!-- Show result -->
                <div style="display:flex;align-items:center;gap:12px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);margin-bottom:4px;">Result</div>
                        <?php if ($m['result'] === 'NR'): ?>
                            <span class="badge badge-pending">No Result</span>
                        <?php else: ?>
                            <span class="team-pill">
                                <span class="team-dot" style="background:<?= getTeamColor($m['result']) ?>"></span>
                                <strong><?= htmlspecialchars($m['result']) ?></strong> won
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($hasPredicted): ?>
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);margin-bottom:4px;">Your Pick</div>
                        <span class="team-pill">
                            <span class="team-dot" style="background:<?= getTeamColor($m['predicted_winner']) ?>"></span>
                            <?= htmlspecialchars($m['predicted_winner']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Points indicator -->
                <?php
                $pts = $db->prepare("SELECT * FROM points WHERE user_id = ? AND fixture_id = ?");
                $pts->execute([$userId, $m['id']]);
                $myPts = $pts->fetch();
                ?>
                <div>
                    <?php if ($myPts): ?>
                        <?php if ($myPts['prediction_correct']): ?>
                            <span class="badge <?= $myPts['is_unique_win'] ? 'badge-unique' : 'badge-win' ?>" style="font-size:14px;padding:6px 14px;">
                                +<?= $myPts['points'] ?> pts <?= $myPts['is_unique_win'] ? '⭐ Unique Win!' : '' ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-loss" style="font-size:14px;padding:6px 14px;"><?= $myPts['points'] ?> pts</span>
                        <?php endif; ?>
                    <?php elseif (!$hasPredicted): ?>
                        <span class="badge badge-pending">No prediction made</span>
                    <?php endif; ?>
                </div>

            <?php elseif ($hasPredicted): ?>
                <!-- Already predicted, show it locked -->
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:8px;height:8px;border-radius:50%;background:var(--accent);"></div>
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);">Your Prediction</div>
                        <div style="font-weight:600;margin-top:2px;">
                            <span class="team-pill">
                                <span class="team-dot" style="background:<?= getTeamColor($m['predicted_winner']) ?>"></span>
                                <?= htmlspecialchars($m['predicted_winner']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div>
                    <span class="badge" style="background:rgba(255,107,0,0.1);color:var(--accent);">🔒 Locked</span>
                    <div style="font-size:11px;color:var(--muted);margin-top:4px;text-align:right;"><?= $m['total_predictions'] ?> predictions total</div>
                </div>

            <?php else: ?>
                <!-- Prediction form -->
                <form method="POST" style="display:flex;align-items:center;gap:12px;flex:1;">
                    <input type="hidden" name="fixture_id" value="<?= $m['id'] ?>">
                    <div style="flex:1;">
                        <label style="font-size:11px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);display:block;margin-bottom:6px;">
                            Who will win?
                        </label>
                        <select name="predicted_winner" required style="width:100%;">
                            <option value="">— Select team —</option>
                            <option value="<?= htmlspecialchars($m['team1']) ?>"><?= htmlspecialchars($m['team1']) ?></option>
                            <option value="<?= htmlspecialchars($m['team2']) ?>"><?= htmlspecialchars($m['team2']) ?></option>
                        </select>
                    </div>
                    <button type="submit" name="predict" class="btn btn-primary" style="margin-top:20px;">
                        Predict →
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<?php pageFooter(); ?>
