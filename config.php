<?php
// config.php - Database and App Configuration

define('DB_HOST', 'db.fr-pari1.bengt.wasmernet.com');
define('DB_USER', '8c30c8b37da6800047c75d46f6a5');          // Change to your DB username
define('DB_PASS', '069c8c30-c8b3-7e7b-8000-6ab28a5b0d2b');              // Change to your DB password
define('DB_NAME', 'ipl_predictor');

define('APP_NAME', 'IPL Predictor');
define('SESSION_TIMEOUT', 3600);    // 1 hour

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;color:red;padding:20px;">DB Connection Failed: ' . $e->getMessage() . '</div>');
        }
    }
    return $pdo;
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function flash($key, $msg = null) {
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
    } else {
        $val = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $val;
    }
}

// Points calculation
// Win: +2, Loss: -1, Unique Win: +3 (instead of +2)
function calculatePoints($fixture_id) {
    $db = getDB();

    $fixture = $db->prepare("SELECT * FROM fixtures WHERE id = ?");
    $fixture->execute([$fixture_id]);
    $fixture = $fixture->fetch();

    if (!$fixture || !$fixture['result'] || $fixture['result'] === 'NR') return false;

    $winner = $fixture['result'];

    // Get all predictions for this fixture
    $preds = $db->prepare("SELECT * FROM predictions WHERE fixture_id = ?");
    $preds->execute([$fixture_id]);
    $predictions = $preds->fetchAll();

    $totalPredictors = count($predictions);
    if ($totalPredictors === 0) return true;

    // Count who predicted winner
    $winnerPredictors = array_filter($predictions, fn($p) => $p['predicted_winner'] === $winner);
    $winnerCount = count($winnerPredictors);

    // Unique win: only 1/3 or fewer predicted the winner
    $isUniqueWin = ($winnerCount <= ceil($totalPredictors / 3));

    // Delete existing points for this fixture
    $db->prepare("DELETE FROM points WHERE fixture_id = ?")->execute([$fixture_id]);

    // Calculate and insert points for each predictor
    $insert = $db->prepare("INSERT INTO points (user_id, fixture_id, points, prediction_correct, is_unique_win) VALUES (?, ?, ?, ?, ?)");

    foreach ($predictions as $pred) {
        if ($pred['predicted_winner'] === $winner) {
            // Correct prediction
            $pts = $isUniqueWin ? 3 : 2;
            $insert->execute([$pred['user_id'], $fixture_id, $pts, 1, $isUniqueWin ? 1 : 0]);
        } else {
            // Wrong prediction
            $insert->execute([$pred['user_id'], $fixture_id, -1, 0, 0]);
        }
    }

    return true;
}

// IPL Teams list
function getIPLTeams() {
    return [
        'Chennai Super Kings',
        'Mumbai Indians',
        'Royal Challengers Bengaluru',
        'Kolkata Knight Riders',
        'Delhi Capitals',
        'Sunrisers Hyderabad',
        'Punjab Kings',
        'Rajasthan Royals',
        'Gujarat Titans',
        'Lucknow Super Giants',
    ];
}

function getTeamShort($team) {
    $map = [
        'Chennai Super Kings'         => 'CSK',
        'Mumbai Indians'              => 'MI',
        'Royal Challengers Bengaluru' => 'RCB',
        'Kolkata Knight Riders'       => 'KKR',
        'Delhi Capitals'              => 'DC',
        'Sunrisers Hyderabad'         => 'SRH',
        'Punjab Kings'                => 'PBKS',
        'Rajasthan Royals'            => 'RR',
        'Gujarat Titans'              => 'GT',
        'Lucknow Super Giants'        => 'LSG',
    ];
    return $map[$team] ?? $team;
}

function getTeamColor($team) {
    $map = [
        'Chennai Super Kings'         => '#F5C518',
        'Mumbai Indians'              => '#004BA0',
        'Royal Challengers Bengaluru' => '#EC1C24',
        'Kolkata Knight Riders'       => '#3A225D',
        'Delhi Capitals'              => '#00589B',
        'Sunrisers Hyderabad'         => '#F7A721',
        'Punjab Kings'                => '#ED1B24',
        'Rajasthan Royals'            => '#EA1A85',
        'Gujarat Titans'              => '#1C1C6B',
        'Lucknow Super Giants'        => '#A4C2E0',
    ];
    return $map[$team] ?? '#888';
}
