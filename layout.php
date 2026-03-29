<?php
// layout.php — shared header/footer functions

function pageHeader($title = 'IPL Predictor', $extraHead = '') {
    $user = getCurrentUser();
    $isAdmin = isAdmin();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title) ?> — IPL Predictor</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg: #0a0c10;
    --surface: #13161d;
    --surface2: #1c2030;
    --border: #252a38;
    --accent: #FF6B00;
    --accent2: #FFD700;
    --text: #e8eaf0;
    --muted: #6b7280;
    --green: #22c55e;
    --red: #ef4444;
    --blue: #3b82f6;
    --purple: #a855f7;
    --radius: 12px;
    --font-display: 'Bebas Neue', sans-serif;
    --font-body: 'DM Sans', sans-serif;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: var(--font-body);
    min-height: 100vh;
}

/* Noise texture overlay */
body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.03'/%3E%3C/svg%3E");
    pointer-events: none;
    z-index: 0;
    opacity: 0.4;
}

/* NAV */
nav {
    background: rgba(10,12,16,0.95);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 100;
}
.nav-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 32px;
    height: 64px;
}
.nav-logo {
    font-family: var(--font-display);
    font-size: 24px;
    letter-spacing: 1px;
    color: var(--accent);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
}
.nav-logo span { color: var(--text); }
.nav-links {
    display: flex;
    gap: 4px;
    flex: 1;
}
.nav-links a {
    color: var(--muted);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    padding: 6px 14px;
    border-radius: 8px;
    transition: all 0.2s;
}
.nav-links a:hover, .nav-links a.active {
    color: var(--text);
    background: var(--surface2);
}
.nav-links a.active { color: var(--accent); }
.nav-user {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-left: auto;
}
.nav-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    color: #000;
}
.nav-user-name {
    font-size: 14px;
    font-weight: 600;
}
.nav-admin-badge {
    font-size: 10px;
    background: var(--accent);
    color: #000;
    padding: 2px 7px;
    border-radius: 20px;
    font-weight: 700;
    letter-spacing: 0.5px;
}
.btn-logout {
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--muted);
    font-size: 13px;
    padding: 6px 14px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
    font-family: var(--font-body);
}
.btn-logout:hover { color: var(--red); border-color: var(--red); }

/* MAIN */
.main {
    max-width: 1200px;
    margin: 0 auto;
    padding: 32px 24px;
    position: relative;
    z-index: 1;
}

/* PAGE HEADER */
.page-header {
    margin-bottom: 32px;
}
.page-title {
    font-family: var(--font-display);
    font-size: 42px;
    letter-spacing: 1px;
    line-height: 1;
    margin-bottom: 6px;
}
.page-subtitle {
    color: var(--muted);
    font-size: 15px;
}

/* FLASH MESSAGES */
.flash {
    padding: 14px 18px;
    border-radius: var(--radius);
    margin-bottom: 24px;
    font-size: 14px;
    font-weight: 500;
    border: 1px solid;
}
.flash-success { background: rgba(34,197,94,0.1); border-color: rgba(34,197,94,0.3); color: var(--green); }
.flash-error   { background: rgba(239,68,68,0.1);  border-color: rgba(239,68,68,0.3);  color: var(--red);   }
.flash-info    { background: rgba(59,130,246,0.1); border-color: rgba(59,130,246,0.3); color: var(--blue);  }

/* CARDS */
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
}
.card-sm { padding: 16px 20px; }

/* BUTTONS */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
    transition: all 0.2s;
    font-family: var(--font-body);
}
.btn-primary {
    background: var(--accent);
    color: #000;
}
.btn-primary:hover { background: #ff8533; transform: translateY(-1px); }
.btn-secondary {
    background: var(--surface2);
    color: var(--text);
    border: 1px solid var(--border);
}
.btn-secondary:hover { border-color: var(--accent); color: var(--accent); }
.btn-danger {
    background: rgba(239,68,68,0.15);
    color: var(--red);
    border: 1px solid rgba(239,68,68,0.3);
}
.btn-danger:hover { background: rgba(239,68,68,0.25); }
.btn-sm { padding: 7px 14px; font-size: 13px; }

/* FORM */
.form-group { margin-bottom: 20px; }
label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 7px;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
input[type=text], input[type=password], input[type=date], input[type=time],
select, textarea {
    width: 100%;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    font-family: var(--font-body);
    font-size: 15px;
    padding: 11px 14px;
    outline: none;
    transition: border-color 0.2s;
}
input:focus, select:focus, textarea:focus {
    border-color: var(--accent);
}
select option { background: var(--surface2); }

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}
th {
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--muted);
    padding: 10px 14px;
    border-bottom: 1px solid var(--border);
}
td {
    padding: 13px 14px;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    vertical-align: middle;
}
tr:last-child td { border-bottom: none; }
tr:hover td { background: rgba(255,255,255,0.02); }

/* BADGES */
.badge {
    display: inline-flex;
    align-items: center;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    padding: 3px 9px;
    border-radius: 20px;
}
.badge-win    { background: rgba(34,197,94,0.15);  color: var(--green);  }
.badge-loss   { background: rgba(239,68,68,0.15);  color: var(--red);    }
.badge-unique { background: rgba(255,215,0,0.15);  color: var(--accent2);}
.badge-pending{ background: rgba(107,114,128,0.15);color: var(--muted);  }

/* GRID */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }

/* STAT CARD */
.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 24px;
}
.stat-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}
.stat-value {
    font-family: var(--font-display);
    font-size: 40px;
    letter-spacing: 1px;
    line-height: 1;
}
.stat-sub { font-size: 12px; color: var(--muted); margin-top: 4px; }

/* TEAM PILL */
.team-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-weight: 600;
    font-size: 13px;
}
.team-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* DIVIDER */
.vs {
    font-family: var(--font-display);
    font-size: 16px;
    color: var(--muted);
    margin: 0 10px;
}

/* MATCH CARD */
.match-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
    transition: border-color 0.2s;
    position: relative;
    overflow: hidden;
}
.match-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--accent), var(--accent2));
    opacity: 0;
    transition: opacity 0.2s;
}
.match-card:hover { border-color: var(--accent); }
.match-card:hover::before { opacity: 1; }
.match-date-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 12px;
}
.match-teams {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
}
.match-team {
    flex: 1;
    text-align: center;
}
.match-team-name {
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 2px;
}
.match-team-short {
    font-family: var(--font-display);
    font-size: 28px;
    letter-spacing: 1px;
}

@media (max-width: 768px) {
    .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
    .page-title { font-size: 30px; }
    .nav-links { display: none; }
}
</style>
<?= $extraHead ?>
</head>
<body>
<?php if (isLoggedIn()): ?>
<nav>
    <div class="nav-inner">
        <a href="dashboard.php" class="nav-logo">🏏 <span>IPL</span>PREDICTOR</a>
        <div class="nav-links">
            <a href="dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : '' ?>>Dashboard</a>
            <a href="fixtures.php" <?= basename($_SERVER['PHP_SELF']) == 'fixtures.php' ? 'class="active"' : '' ?>>Fixtures</a>
            <a href="leaderboard.php" <?= basename($_SERVER['PHP_SELF']) == 'leaderboard.php' ? 'class="active"' : '' ?>>Leaderboard</a>
            <?php if ($isAdmin): ?>
            <a href="admin.php" <?= basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'class="active"' : '' ?>>⚙️ Admin</a>
            <a href="admin_users.php" <?= basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'class="active"' : '' ?>>Users</a>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <div class="nav-avatar"><?= strtoupper(substr($user['display_name'], 0, 1)) ?></div>
            <div>
                <div class="nav-user-name"><?= htmlspecialchars($user['display_name']) ?></div>
                <?php if ($isAdmin): ?><div><span class="nav-admin-badge">ADMIN</span></div><?php endif; ?>
            </div>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>
<?php endif; ?>
<div class="main">
<?php
    if ($msg = flash('success')): ?><div class="flash flash-success"><?= htmlspecialchars($msg) ?></div><?php endif;
    if ($msg = flash('error')):   ?><div class="flash flash-error"><?= htmlspecialchars($msg) ?></div><?php endif;
    if ($msg = flash('info')):    ?><div class="flash flash-info"><?= htmlspecialchars($msg) ?></div><?php endif;
?>
<?php
}

function pageFooter() {
    ?>
</div>
<footer style="text-align:center;padding:32px;color:var(--muted);font-size:12px;border-top:1px solid var(--border);margin-top:60px;">
    IPL Office Predictor &mdash; <?= date('Y') ?>
</footer>
</body>
</html>
<?php
}
