<?php
require_once 'config.php';
require_once 'layout.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];

// My total points
$stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) as total FROM points WHERE user_id = ?");
$stmt->execute([$userId]);
$myPoints = $stmt->fetchColumn();

// My rank
$ranks = $db->query("SELECT user_id, SUM(points) as total FROM points GROUP BY user_id ORDER BY total DESC");
$rankData = $ranks->fetchAll();
$myRank = 1;
foreach ($rankData as $i => $r) {
    if ($r['user_id'] == $userId) { $myRank = $i + 1; break; }
}
$totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn();

// My prediction stats
$stmt = $db->prepare("SELECT
    COUNT(*) as total_predicted,
    SUM(CASE WHEN prediction_correct = 1 THEN 1 ELSE 0 END) as correct,
    SUM(CASE WHEN is_unique_win = 1 THEN 1 ELSE 0 END) as unique_wins
    FROM points WHERE user_id = ?");
$stmt->execute([$userId]);
$myStats = $stmt->fetch();

// Upcoming fixtures (next 5 not yet predicted)
$upcoming = $db->prepare("
    SELECT f.*, p.predicted_winner 
    FROM fixtures f
    LEFT JOIN predictions p ON p.fixture_id = f.id AND p.user_id = ?
    WHERE f.result IS NULL
    ORDER BY f.match_date ASC, f.match_time ASC
    LIMIT 6
");
$upcoming->execute([$userId]);
$upcomingMatches = $upcoming->fetchAll();

// Recent results with my prediction
$recent = $db->prepare("
    SELECT f.*, p.predicted_winner, pt.points, pt.is_unique_win, pt.prediction_correct
    FROM fixtures f
    LEFT JOIN predictions p ON p.fixture_id = f.id AND p.user_id = ?
    LEFT JOIN points pt ON pt.fixture_id = f.id AND pt.user_id = ?
    WHERE f.result IS NOT NULL AND f.result != 'NR'
    ORDER BY f.result_updated_at DESC
    LIMIT 5
");
$recent->execute([$userId, $userId]);
$recentResults = $recent->fetchAll();

// Top 3 leaderboard
$top3 = $db->query("
    SELECT u.display_name, COALESCE(SUM(pt.points), 0) as total_pts,
           COUNT(CASE WHEN pt.prediction_correct = 1 THEN 1 END) as wins
    FROM users u
    LEFT JOIN points pt ON pt.user_id = u.id
    WHERE u.is_admin = 0
    GROUP BY u.id, u.display_name
    ORDER BY total_pts DESC
    LIMIT 3
")->fetchAll();

pageHeader('Dashboard');
?>

<div class="page-header">
    <div class="page-title">DASHBOARD</div>
    <div class="page-subtitle">IPL 2025 Office Prediction League</div>
</div>

<!-- Stat Cards -->
<div class="grid-4" style="margin-bottom:28px;">
    <div class="stat-card" style="border-color: rgba(255,107,0,0.3);">
        <div class="stat-label">My Points</div>
        <div class="stat-value" style="color:var(--accent)"><?= $myPoints >= 0 ? '+' . $myPoints : $myPoints ?></div>
        <div class="stat-sub">Total score</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">My Rank</div>
        <div class="stat-value">#<?= $myRank ?></div>
        <div class="stat-sub">of <?= $totalUsers ?> participants</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Correct Picks</div>
        <div class="stat-value" style="color:var(--green)"><?= $myStats['correct'] ?? 0 ?></div>
        <div class="stat-sub">from <?= $myStats['total_predicted'] ?? 0 ?> predictions</div>
    </div>
    <div class="stat-card" style="border-color: rgba(255,215,0,0.3);">
        <div class="stat-label">Unique Wins ⭐</div>
        <div class="stat-value" style="color:var(--accent2)"><?= $myStats['unique_wins'] ?? 0 ?></div>
        <div class="stat-sub">+3 pts each</div>
    </div>
</div>

<div class="grid-2">
    <!-- Upcoming Fixtures -->
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <h2 style="font-size:16px;font-weight:700;">Upcoming Fixtures</h2>
            <a href="fixtures.php" class="btn btn-secondary btn-sm">View All →</a>
        </div>
        <?php if (empty($upcomingMatches)): ?>
            <div class="card" style="text-align:center;color:var(--muted);padding:40px;">
                No upcoming fixtures to predict
            </div>
        <?php else: ?>
        <?php foreach ($upcomingMatches as $m): ?>
        <div class="match-card" style="margin-bottom:12px;">
            <div class="match-date-label">
                Match #<?= $m['match_number'] ?> · <?= date('D, d M', strtotime($m['match_date'])) ?> · <?= date('g:i A', strtotime($m['match_time'])) ?>
            </div>
            <div class="match-teams">
                <div class="match-team">
                    <div class="match-team-short" style="color:<?= getTeamColor($m['team1']) ?>"><?= getTeamShort($m['team1']) ?></div>
                    <div class="match-team-name"><?= htmlspecialchars($m['team1']) ?></div>
                </div>
                <div class="vs">VS</div>
                <div class="match-team">
                    <div class="match-team-short" style="color:<?= getTeamColor($m['team2']) ?>"><?= getTeamShort($m['team2']) ?></div>
                    <div class="match-team-name"><?= htmlspecialchars($m['team2']) ?></div>
                </div>
            </div>
            <?php if ($m['predicted_winner']): ?>
                <div style="text-align:center;">
                    <span class="badge" style="background:rgba(255,107,0,0.15);color:var(--accent);font-size:12px;">
                        ✓ Predicted: <?= getTeamShort($m['predicted_winner']) ?>
                    </span>
                </div>
            <?php else: ?>
                <div style="text-align:center;">
                    <a href="fixtures.php#match-<?= $m['id'] ?>" class="btn btn-primary btn-sm">Make Prediction</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div>
        <!-- Recent Results -->
        <div style="margin-bottom:28px;">
            <h2 style="font-size:16px;font-weight:700;margin-bottom:16px;">Recent Results</h2>
            <?php if (empty($recentResults)): ?>
                <div class="card" style="text-align:center;color:var(--muted);padding:40px;">
                    No results yet
                </div>
            <?php else: ?>
            <div class="card" style="padding:0;overflow:hidden;">
                <table>
                    <thead>
                        <tr>
                            <th>Match</th>
                            <th>Result</th>
                            <th>My Pick</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentResults as $r): ?>
                        <tr>
                            <td style="font-size:13px;">
                                <span style="color:var(--muted)">#<?= $r['match_number'] ?></span><br>
                                <span style="font-weight:600;"><?= getTeamShort($r['team1']) ?> vs <?= getTeamShort($r['team2']) ?></span>
                            </td>
                            <td>
                                <span class="team-pill">
                                    <span class="team-dot" style="background:<?= getTeamColor($r['result']) ?>"></span>
                                    <?= getTeamShort($r['result']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['predicted_winner']): ?>
                                    <span class="team-pill">
                                        <span class="team-dot" style="background:<?= getTeamColor($r['predicted_winner']) ?>"></span>
                                        <?= getTeamShort($r['predicted_winner']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--muted);font-size:12px;">No pick</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['points'] !== null): ?>
                                    <?php if ($r['prediction_correct']): ?>
                                        <span class="badge <?= $r['is_unique_win'] ? 'badge-unique' : 'badge-win' ?>">
                                            +<?= $r['points'] ?> <?= $r['is_unique_win'] ? '⭐' : '' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-loss"><?= $r['points'] ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color:var(--muted);font-size:12px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Mini Leaderboard -->
        <div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                <h2 style="font-size:16px;font-weight:700;">Top Predictors</h2>
                <a href="leaderboard.php" class="btn btn-secondary btn-sm">Full Board →</a>
            </div>
            <div class="card" style="padding:0;overflow:hidden;">
                <table>
                    <thead><tr><th>#</th><th>Name</th><th>Points</th></tr></thead>
                    <tbody>
                    <?php foreach ($top3 as $i => $p): ?>
                    <tr>
                        <td style="font-family:var(--font-display);font-size:20px;color:<?= $i === 0 ? 'var(--accent2)' : ($i === 1 ? '#aaa' : '#cd7f32') ?>">
                            <?= ['🥇','🥈','🥉'][$i] ?>
                        </td>
                        <td style="font-weight:600;"><?= htmlspecialchars($p['display_name']) ?></td>
                        <td style="font-family:var(--font-display);font-size:22px;color:var(--accent)">
                            <?= $p['total_pts'] >= 0 ? '+' . $p['total_pts'] : $p['total_pts'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Points Key -->
<div class="card" style="margin-top:28px;padding:16px 24px;">
    <div style="font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);margin-bottom:10px;">Points System</div>
    <div style="display:flex;gap:24px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <span class="badge badge-win">+2</span> Correct prediction
        </div>
        <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <span class="badge badge-loss">-1</span> Wrong prediction
        </div>
        <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <span class="badge badge-unique">+3 ⭐</span> Unique win (≤1/3 of players picked winner)
        </div>
    </div>
</div>

<?php pageFooter(); ?>
