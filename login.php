<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['is_admin']  = $user['is_admin'];
            $_SESSION['username']  = $user['username'];
            flash('success', 'Welcome back, ' . $user['display_name'] . '!');
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — IPL Predictor</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #0a0c10; --surface: #13161d; --surface2: #1c2030;
    --border: #252a38; --accent: #FF6B00; --accent2: #FFD700;
    --text: #e8eaf0; --muted: #6b7280; --red: #ef4444;
    --font-display: 'Bebas Neue', sans-serif;
    --font-body: 'DM Sans', sans-serif;
}
body {
    background: var(--bg); color: var(--text); font-family: var(--font-body);
    min-height: 100vh; display: flex; align-items: center; justify-content: center;
    position: relative; overflow: hidden;
}
/* Animated background */
body::before {
    content: '';
    position: fixed; inset: 0;
    background: radial-gradient(ellipse at 20% 50%, rgba(255,107,0,0.08) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 50%, rgba(255,215,0,0.05) 0%, transparent 60%);
    pointer-events: none;
}
.login-wrap {
    width: 100%; max-width: 440px; padding: 24px;
    position: relative; z-index: 1;
}
.login-logo {
    text-align: center; margin-bottom: 40px;
}
.login-logo-icon {
    font-size: 48px; line-height: 1; margin-bottom: 12px;
}
.login-logo h1 {
    font-family: var(--font-display);
    font-size: 48px; letter-spacing: 2px; line-height: 1;
}
.login-logo h1 span { color: var(--accent); }
.login-logo p { color: var(--muted); font-size: 14px; margin-top: 8px; }
.login-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 36px;
}
.login-card h2 {
    font-size: 22px; font-weight: 700; margin-bottom: 24px;
}
.form-group { margin-bottom: 20px; }
label {
    display: block; font-size: 12px; font-weight: 700;
    letter-spacing: 0.8px; text-transform: uppercase;
    color: var(--muted); margin-bottom: 7px;
}
input {
    width: 100%; background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 10px; color: var(--text);
    font-family: var(--font-body); font-size: 15px;
    padding: 13px 16px; outline: none;
    transition: border-color 0.2s;
}
input:focus { border-color: var(--accent); }
.btn-login {
    width: 100%; padding: 14px;
    background: var(--accent); color: #000;
    border: none; border-radius: 10px;
    font-family: var(--font-display);
    font-size: 20px; letter-spacing: 1px;
    cursor: pointer; transition: all 0.2s;
    margin-top: 8px;
}
.btn-login:hover { background: #ff8533; transform: translateY(-1px); }
.error-msg {
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.3);
    color: var(--red);
    border-radius: 8px; padding: 12px 16px;
    font-size: 13px; margin-bottom: 20px;
}
.demo-note {
    text-align: center; margin-top: 20px;
    font-size: 12px; color: var(--muted);
}
</style>
</head>
<body>
<div class="login-wrap">
    <div class="login-logo">
        <div class="login-logo-icon">🏏</div>
        <h1><span>IPL</span> PREDICTOR</h1>
        <p>Office Prediction League</p>
    </div>
    <div class="login-card">
        <h2>Sign In</h2>
        <?php if ($error): ?>
        <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn-login">LOGIN →</button>
        </form>
        <div class="demo-note">Contact your admin if you don't have an account</div>
    </div>
</div>
</body>
</html>
