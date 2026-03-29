<?php
require_once 'config.php';
require_once 'layout.php';
requireAdmin();

$db = getDB();
$activeTab = $_GET['tab'] ?? 'fixtures';

// ── Handle Actions ──────────────────────────────────────────

// Add single fixture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_fixture'])) {
    $required = ['match_number', 'team1', 'team2', 'match_date', 'match_time'];
    $ok = true;
    foreach ($required as $r) { if (empty($_POST[$r])) { $ok = false; break; } }
    if ($_POST['team1'] === $_POST['team2']) { $ok = false; flash('error', 'Team 1 and Team 2 cannot be the same.'); }

    if ($ok) {
        $stmt = $db->prepare("INSERT INTO fixtures (match_number, team1, team2, match_date, match_time, venue) VALUES (?,?,?,?,?,?)");
        $stmt->execute([
            (int)$_POST['match_number'],
            $_POST['team1'],
            $_POST['team2'],
            $_POST['match_date'],
            $_POST['match_time'],
            trim($_POST['venue'] ?? ''),
        ]);
        flash('success', 'Fixture added successfully.');
    } else {
        if (!isset($_SESSION['flash']['error'])) flash('error', 'Please fill all required fields.');
    }
    header('Location: admin.php?tab=fixtures');
    exit;
}

// Bulk upload fixtures via CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_upload'])) {
    $csv = trim($_POST['csv_data'] ?? '');
    $lines = array_filter(explode("\n", $csv));
    $added = 0; $errors = [];
    $stmt = $db->prepare("INSERT IGNORE INTO fixtures (match_number, team1, team2, match_date, match_time, venue) VALUES (?,?,?,?,?,?)");
    foreach ($lines as $li => $line) {
        $parts = str_getcsv(trim($line));
        if (count($parts) < 5) { $errors[] = "Line " . ($li+1) . ": not enough columns"; continue; }
        [$num, $team1, $team2, $date, $time] = $parts;
        $venue = $parts[5] ?? '';
        if ($team1 === $team2) { $errors[] = "Line " . ($li+1) . ": same team"; continue; }
        try {
            $stmt->execute([(int)$num, trim($team1), trim($team2), trim($date), trim($time), trim($venue)]);
            $added++;
        } catch (Exception $e) {
            $errors[] = "Line " . ($li+1) . ": " . $e->getMessage();
        }
    }
    flash('success', "$added fixture(s) imported." . ($errors ? ' Errors: ' . implode(', ', $errors) : ''));
    header('Location: admin.php?tab=fixtures');
    exit;
}

// Delete fixture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_fixture'])) {
    $fid = (int)$_POST['fixture_id'];
    $db->prepare("DELETE FROM points WHERE fixture_id = ?")->execute([$fid]);
    $db->prepare("DELETE FROM predictions WHERE fixture_id = ?")->execute([$fid]);
    $db->prepare("DELETE FROM fixtures WHERE id = ?")->execute([$fid]);
    flash('success', 'Fixture deleted.');
    header('Location: admin.php?tab=fixtures');
    exit;
}

// Update result
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_result'])) {
    $fid = (int)$_POST['fixture_id'];
    $result = trim($_POST['result']);

    $db->prepare("UPDATE fixtures SET result = ?, result_updated_at = NOW() WHERE id = ?")->execute([$result, $fid]);

    if ($result && $result !== 'NR') {
        calculatePoints($fid);
        flash('success', 'Result updated and points calculated!');
    } else {
        flash('success', 'Result updated.');
    }
    header('Location: admin.php?tab=results');
    exit;
}

// Clear result
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_result'])) {
    $fid = (int)$_POST['fixture_id'];
    $db->prepare("UPDATE fixtures SET result = NULL, result_updated_at = NULL WHERE id = ?")->execute([$fid]);
    $db->prepare("DELETE FROM points WHERE fixture_id = ?")->execute([$fid]);
    flash('info', 'Result cleared and points removed.');
    header('Location: admin.php?tab=results');
    exit;
}

// Get fixtures
$fixtures = $db->query("SELECT * FROM fixtures ORDER BY match_date ASC, match_time ASC")->fetchAll();
$pendingResults = array_filter($fixtures, fn($f) => $f['result'] === null);
$completedResults = array_filter($fixtures, fn($f) => $f['result'] !== null);

// Stats
$totalUsers = $db->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn();
$totalPredictions = $db->query("SELECT COUNT(*) FROM predictions")->fetchColumn();

$teams = getIPLTeams();

pageHeader('Admin Panel');
?>

<div class="page-header">
    <div class="page-title">ADMIN PANEL</div>
    <div class="page-subtitle">Manage fixtures, results, and users</div>
</div>

<!-- Stats Row -->
<div class="grid-4" style="margin-bottom:28px;">
    <div class="stat-card">
        <div class="stat-label">Total Fixtures</div>
        <div class="stat-value"><?= count($fixtures) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending Results</div>
        <div class="stat-value" style="color:var(--accent)"><?= count($pendingResults) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Participants</div>
        <div class="stat-value"><?= $totalUsers ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Predictions</div>
        <div class="stat-value"><?= $totalPredictions ?></div>
    </div>
</div>

<!-- Tabs -->
<div style="display:flex;gap:4px;border-bottom:1px solid var(--border);margin-bottom:24px;">
    <?php foreach (['fixtures' => '📅 Fixtures', 'results' => '🏆 Update Results', 'bulk' => '📤 Bulk Upload'] as $tab => $label): ?>
    <a href="?tab=<?= $tab ?>" style="padding:10px 20px;font-size:14px;font-weight:600;text-decoration:none;border-bottom:2px solid <?= $activeTab == $tab ? 'var(--accent)' : 'transparent' ?>;color:<?= $activeTab == $tab ? 'var(--accent)' : 'var(--muted)' ?>;transition:all 0.2s;">
        <?= $label ?>
    </a>
    <?php endforeach; ?>
</div>

<?php if ($activeTab === 'fixtures'): ?>
<!-- ── FIXTURES TAB ── -->
<div class="grid-2" style="gap:24px;margin-bottom:28px;">
    <div class="card">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:20px;">Add Single Fixture</h3>
        <form method="POST">
            <div class="grid-2">
                <div class="form-group">
                    <label>Match Number *</label>
                    <input type="text" name="match_number" placeholder="e.g. 1" required>
                </div>
                <div class="form-group">
                    <label>Venue</label>
                    <input type="text" name="venue" placeholder="e.g. Wankhede Stadium">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Team 1 *</label>
                    <select name="team1" required>
                        <option value="">Select team</option>
                        <?php foreach ($teams as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Team 2 *</label>
                    <select name="team2" required>
                        <option value="">Select team</option>
                        <?php foreach ($teams as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Match Date *</label>
                    <input type="date" name="match_date" required>
                </div>
                <div class="form-group">
                    <label>Match Time *</label>
                    <input type="time" name="match_time" value="19:30" required>
                </div>
            </div>
            <button type="submit" name="add_fixture" class="btn btn-primary">+ Add Fixture</button>
        </form>
    </div>

    <!-- Fixtures List -->
    <div>
        <h3 style="font-size:15px;font-weight:700;margin-bottom:16px;">All Fixtures (<?= count($fixtures) ?>)</h3>
        <?php if (empty($fixtures)): ?>
            <div class="card" style="text-align:center;color:var(--muted);padding:40px;">No fixtures yet</div>
        <?php else: ?>
        <div class="card" style="padding:0;overflow:hidden;max-height:480px;overflow-y:auto;">
            <table>
                <thead><tr><th>#</th><th>Match</th><th>Date</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($fixtures as $f): ?>
                <tr>
                    <td style="color:var(--muted);"><?= $f['match_number'] ?></td>
                    <td style="font-weight:600;font-size:13px;"><?= getTeamShort($f['team1']) ?> vs <?= getTeamShort($f['team2']) ?></td>
                    <td style="font-size:12px;color:var(--muted);"><?= date('d M', strtotime($f['match_date'])) ?></td>
                    <td>
                        <?php if ($f['result']): ?>
                            <span class="badge badge-win">Done</span>
                        <?php else: ?>
                            <span class="badge badge-pending">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$f['result']): ?>
                        <form method="POST" onsubmit="return confirm('Delete this fixture and all its predictions?')">
                            <input type="hidden" name="fixture_id" value="<?= $f['id'] ?>">
                            <button type="submit" name="delete_fixture" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($activeTab === 'results'): ?>
<!-- ── RESULTS TAB ── -->
<h3 style="font-size:15px;font-weight:700;margin-bottom:16px;">Update Match Results</h3>

<?php if (count($pendingResults) > 0): ?>
<div style="margin-bottom:28px;">
    <div style="font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--accent);margin-bottom:12px;">
        ⏳ Awaiting Results (<?= count($pendingResults) ?>)
    </div>
    <div style="display:grid;gap:12px;">
    <?php foreach ($pendingResults as $f): ?>
    <div class="card card-sm">
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <div style="flex:1;">
                <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">
                    Match #<?= $f['match_number'] ?> · <?= date('d M Y', strtotime($f['match_date'])) ?>
                </div>
                <div style="font-weight:700;font-size:15px;">
                    <span style="color:<?= getTeamColor($f['team1']) ?>"><?= getTeamShort($f['team1']) ?></span>
                    <span style="color:var(--muted);margin:0 8px;">vs</span>
                    <span style="color:<?= getTeamColor($f['team2']) ?>"><?= getTeamShort($f['team2']) ?></span>
                </div>
                <div style="font-size:12px;color:var(--muted);margin-top:2px;"><?= htmlspecialchars($f['team1']) ?> vs <?= htmlspecialchars($f['team2']) ?></div>
            </div>
            <?php
            $predCount = $db->prepare("SELECT COUNT(*) FROM predictions WHERE fixture_id = ?");
            $predCount->execute([$f['id']]);
            $pc = $predCount->fetchColumn();
            ?>
            <div style="font-size:12px;color:var(--muted);text-align:center;">
                <?= $pc ?> predictions
            </div>
            <form method="POST" style="display:flex;gap:10px;align-items:center;">
                <input type="hidden" name="fixture_id" value="<?= $f['id'] ?>">
                <select name="result" required style="min-width:220px;">
                    <option value="">— Select winner —</option>
                    <option value="<?= htmlspecialchars($f['team1']) ?>"><?= htmlspecialchars($f['team1']) ?> won</option>
                    <option value="<?= htmlspecialchars($f['team2']) ?>"><?= htmlspecialchars($f['team2']) ?> won</option>
                    <option value="NR">No Result</option>
                </select>
                <button type="submit" name="update_result" class="btn btn-primary btn-sm">Update →</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (count($completedResults) > 0): ?>
<div>
    <div style="font-size:12px;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--muted);margin-bottom:12px;">
        ✅ Completed (<?= count($completedResults) ?>)
    </div>
    <div class="card" style="padding:0;overflow:hidden;">
        <table>
            <thead><tr><th>#</th><th>Match</th><th>Date</th><th>Result</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($completedResults as $f): ?>
            <tr>
                <td style="color:var(--muted);"><?= $f['match_number'] ?></td>
                <td style="font-weight:600;"><?= getTeamShort($f['team1']) ?> vs <?= getTeamShort($f['team2']) ?></td>
                <td style="font-size:12px;color:var(--muted);"><?= date('d M Y', strtotime($f['match_date'])) ?></td>
                <td>
                    <?php if ($f['result'] === 'NR'): ?>
                        <span class="badge badge-pending">No Result</span>
                    <?php else: ?>
                        <span class="team-pill">
                            <span class="team-dot" style="background:<?= getTeamColor($f['result']) ?>"></span>
                            <?= htmlspecialchars($f['result']) ?>
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="POST" onsubmit="return confirm('Clear result? This will remove all points for this match.')">
                        <input type="hidden" name="fixture_id" value="<?= $f['id'] ?>">
                        <button type="submit" name="clear_result" class="btn btn-secondary btn-sm">Clear</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (empty($fixtures)): ?>
<div class="card" style="text-align:center;color:var(--muted);padding:60px;">No fixtures uploaded yet.</div>
<?php endif; ?>

<?php elseif ($activeTab === 'bulk'): ?>
<!-- ── BULK UPLOAD TAB ── -->
<div class="grid-2">
    <div class="card">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:8px;">Bulk Import CSV</h3>
        <p style="font-size:13px;color:var(--muted);margin-bottom:20px;">
            Paste CSV data with columns: <strong>match_number, team1, team2, date (YYYY-MM-DD), time (HH:MM), venue</strong>
        </p>
        <form method="POST">
            <div class="form-group">
                <label>CSV Data</label>
                <textarea name="csv_data" rows="12" placeholder="1,Chennai Super Kings,Mumbai Indians,2025-03-22,19:30,Wankhede Stadium
2,Royal Challengers Bengaluru,Kolkata Knight Riders,2025-03-23,15:30,M Chinnaswamy Stadium
3,Delhi Capitals,Sunrisers Hyderabad,2025-03-23,19:30,Arun Jaitley Stadium"></textarea>
            </div>
            <button type="submit" name="bulk_upload" class="btn btn-primary">Import Fixtures</button>
        </form>
    </div>
    <div>
        <div class="card" style="margin-bottom:16px;">
            <h3 style="font-size:14px;font-weight:700;margin-bottom:12px;">📋 Team Names (exact spelling required)</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                <?php foreach ($teams as $t): ?>
                <div style="font-size:12px;padding:6px 10px;background:var(--surface2);border-radius:6px;font-family:monospace;">
                    <?= htmlspecialchars($t) ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <h3 style="font-size:14px;font-weight:700;margin-bottom:10px;">📐 CSV Format Example</h3>
            <pre style="font-size:11px;color:var(--muted);overflow:auto;line-height:1.6;">1,Chennai Super Kings,Mumbai Indians,2025-03-22,19:30,Wankhede
2,RCB,KKR,2025-03-23,15:30,Chinnaswamy</pre>
            <div style="font-size:12px;color:var(--muted);margin-top:10px;">
                • Date format: <strong>YYYY-MM-DD</strong><br>
                • Time format: <strong>HH:MM</strong> (24hr)<br>
                • Venue is optional<br>
                • Duplicate match numbers are skipped
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php pageFooter(); ?>
