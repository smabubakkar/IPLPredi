<?php
require_once 'config.php';
require_once 'layout.php';
requireLogin();

$db = getDB();

$leaderboard = $db->query("
    SELECT 
        u.id,
        u.display_name,
        COALESCE(SUM(pt.points), 0) as total_pts,
        COUNT(DISTINCT CASE WHEN pt.prediction_correct = 1 THEN pt.fixture_id END) as correct_picks,
        COUNT(DISTINCT CASE WHEN pt.is_unique_win = 1 THEN pt.fixture_id END) as unique_wins,
        COUNT(DISTINCT CASE WHEN pt.prediction_correct = 0 THEN pt.fixture_id END) as wrong_picks,
        COUNT(DISTINCT p.fixture_id) as total_predicted
    FROM users u
    LEFT JOIN points pt ON pt.user_id = u.id
    LEFT JOIN predictions p ON p.user_id = u.id
    WHERE u.is_admin = 0
    GROUP BY u.id, u.display_name
    ORDER BY total_pts DESC, correct_picks DESC
")->fetchAll();

$totalMatches = $db->query("SELECT COUNT(*) FROM fixtures WHERE result IS NOT NULL AND result != 'NR'")->fetchColumn();
$myId = $_SESSION['user_id'];

pageHeader('Leaderboard');
?>

<div class="page-header">
    <div class="page-title">LEADERBOARD</div>
    <div class="page-subtitle"><?= $totalMatches ?> match<?= $totalMatches != 1 ? 'es' : '' ?> completed · Updated live</div>
</div>

<!-- Top 3 podium -->
<?php if (count($leaderboard) >= 3): ?>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:32px;align-items:end;">
    <?php
    $podiumOrder = [1, 0, 2]; // 2nd, 1st, 3rd display order
    $podiumInfo = [
        ['height' => '120px', 'emoji' => '🥇', 'color' => 'var(--accent2)', 'label' => '1ST'],
        ['height' => '80px',  'emoji' => '🥈', 'color' => '#aaa',          'label' => '2ND'],
        ['height' => '60px',  'emoji' => '🥉', 'color' => '#cd7f32',       'label' => '3RD'],
    ];
    // Reorder for display
    $displayOrder = [$leaderboard[1], $leaderboard[0], $leaderboard[2]];
    $displayInfo  = [$podiumInfo[1], $podiumInfo[0], $podiumInfo[2]];
    foreach ($displayOrder as $di => $player):
        $pi = $displayInfo[$di];
    ?>
    <div style="text-align:center;">
        <div style="font-size:36px;margin-bottom:8px;"><?= $pi['emoji'] ?></div>
        <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?= htmlspecialchars($player['display_name']) ?></div>
        <div style="font-family:var(--font-display);font-size:28px;color:<?= $pi['color'] ?>;">
            <?= $player['total_pts'] >= 0 ? '+' : '' ?><?= $player['total_pts'] ?>
        </div>
        <div style="font-size:11px;color:var(--muted);margin-top:2px;"><?= $player['correct_picks'] ?> correct · <?= $player['unique_wins'] ?> ⭐</div>
        <div style="background:var(--surface2);border:1px solid var(--border);border-bottom:none;height:<?= $pi['height'] ?>;border-radius:8px 8px 0 0;margin-top:12px;
            background:linear-gradient(180deg, rgba(255,255,255,0.05) 0%, transparent 100%);
            border-color:<?= $pi['color'] ?>;border-top-width:3px;">
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Full Table -->
<div class="card" style="padding:0;overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
        <h2 style="font-size:15px;font-weight:700;">Full Rankings</h2>
        <div style="font-size:12px;color:var(--muted);"><?= count($leaderboard) ?> participants</div>
    </div>
    <table>
        <thead>
            <tr>
                <th style="width:50px;">Rank</th>
                <th>Name</th>
                <th>Predicted</th>
                <th>✓ Correct</th>
                <th>⭐ Unique</th>
                <th>✗ Wrong</th>
                <th style="text-align:right;">Points</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($leaderboard as $i => $p): ?>
        <tr style="<?= $p['id'] == $myId ? 'background:rgba(255,107,0,0.05);' : '' ?>">
            <td>
                <span style="font-family:var(--font-display);font-size:20px;color:var(--muted);">
                    <?php if ($i === 0): ?>🥇
                    <?php elseif ($i === 1): ?>🥈
                    <?php elseif ($i === 2): ?>🥉
                    <?php else: ?><?= $i + 1 ?><?php endif; ?>
                </span>
            </td>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#000;">
                        <?= strtoupper(substr($p['display_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:600;"><?= htmlspecialchars($p['display_name']) ?></div>
                        <?php if ($p['id'] == $myId): ?>
                            <div style="font-size:11px;color:var(--accent);">← You</div>
                        <?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="color:var(--muted);"><?= $p['total_predicted'] ?></td>
            <td>
                <?php if ($p['correct_picks'] > 0): ?>
                <span style="color:var(--green);font-weight:600;"><?= $p['correct_picks'] ?></span>
                <?php else: ?>
                <span style="color:var(--muted);">0</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($p['unique_wins'] > 0): ?>
                <span style="color:var(--accent2);font-weight:600;"><?= $p['unique_wins'] ?> ⭐</span>
                <?php else: ?>
                <span style="color:var(--muted);">0</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($p['wrong_picks'] > 0): ?>
                <span style="color:var(--red);"><?= $p['wrong_picks'] ?></span>
                <?php else: ?>
                <span style="color:var(--muted);">0</span>
                <?php endif; ?>
            </td>
            <td style="text-align:right;">
                <span style="font-family:var(--font-display);font-size:24px;color:<?= $p['total_pts'] >= 0 ? 'var(--green)' : 'var(--red)' ?>;">
                    <?= $p['total_pts'] >= 0 ? '+' : '' ?><?= $p['total_pts'] ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php pageFooter(); ?>
