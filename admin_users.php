<?php
require_once 'config.php';
require_once 'layout.php';
requireAdmin();

$db = getDB();

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $displayName = trim($_POST['display_name']);
    $password = $_POST['password'];
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;

    if (!$username || !$displayName || !$password) {
        flash('error', 'All fields are required.');
    } elseif (strlen($password) < 6) {
        flash('error', 'Password must be at least 6 characters.');
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (username, password, display_name, is_admin) VALUES (?,?,?,?)")
               ->execute([$username, $hash, $displayName, $isAdmin]);
            flash('success', "User '$displayName' created successfully.");
        } catch (Exception $e) {
            flash('error', 'Username already exists.');
        }
    }
    header('Location: admin_users.php');
    exit;
}

// Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $uid = (int)$_POST['user_id'];
    $newPass = $_POST['new_password'];
    if (strlen($newPass) < 6) {
        flash('error', 'Password must be at least 6 characters.');
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $uid]);
        flash('success', 'Password reset successfully.');
    }
    header('Location: admin_users.php');
    exit;
}

// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $uid = (int)$_POST['user_id'];
    if ($uid == $_SESSION['user_id']) {
        flash('error', 'You cannot delete your own account.');
    } else {
        $db->prepare("DELETE FROM points WHERE user_id = ?")->execute([$uid]);
        $db->prepare("DELETE FROM predictions WHERE user_id = ?")->execute([$uid]);
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        flash('success', 'User deleted.');
    }
    header('Location: admin_users.php');
    exit;
}

$users = $db->query("
    SELECT u.*, 
           COUNT(DISTINCT p.id) as prediction_count,
           COALESCE(SUM(pt.points), 0) as total_points
    FROM users u
    LEFT JOIN predictions p ON p.user_id = u.id
    LEFT JOIN points pt ON pt.user_id = u.id
    GROUP BY u.id
    ORDER BY u.is_admin DESC, u.display_name ASC
")->fetchAll();

pageHeader('User Management');
?>

<div class="page-header">
    <div class="page-title">USER MANAGEMENT</div>
    <div class="page-subtitle">Add and manage participants</div>
</div>

<div class="grid-2">
    <!-- Add User Form -->
    <div class="card">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:20px;">Add New User</h3>
        <form method="POST">
            <div class="form-group">
                <label>Display Name *</label>
                <input type="text" name="display_name" placeholder="e.g. John Doe" required>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" placeholder="e.g. johndoe" required>
            </div>
            <div class="form-group">
                <label>Password * (min 6 chars)</label>
                <input type="text" name="password" placeholder="Set a password" required>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:10px;">
                <input type="checkbox" name="is_admin" id="is_admin" style="width:auto;margin:0;">
                <label for="is_admin" style="margin:0;text-transform:none;font-size:14px;cursor:pointer;">
                    Make this user an Admin
                </label>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary">Create User</button>
        </form>
    </div>

    <!-- Users List -->
    <div>
        <h3 style="font-size:15px;font-weight:700;margin-bottom:16px;">All Users (<?= count($users) ?>)</h3>
        <div class="card" style="padding:0;overflow:hidden;">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Predictions</th>
                        <th>Points</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;color:#000;">
                                <?= strtoupper(substr($u['display_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($u['display_name']) ?></div>
                                <div style="font-size:11px;color:var(--muted);">@<?= htmlspecialchars($u['username']) ?></div>
                            </div>
                            <?php if ($u['is_admin']): ?>
                                <span class="nav-admin-badge">ADMIN</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td style="color:var(--muted);"><?= $u['prediction_count'] ?></td>
                    <td style="font-family:var(--font-display);font-size:20px;color:<?= $u['total_points'] >= 0 ? 'var(--green)' : 'var(--red)' ?>">
                        <?= $u['total_points'] >= 0 ? '+' : '' ?><?= $u['total_points'] ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <!-- Reset Password -->
                            <button onclick="showReset(<?= $u['id'] ?>, '<?= htmlspecialchars($u['display_name'], ENT_QUOTES) ?>')"
                                    class="btn btn-secondary btn-sm">Reset PW</button>
                            <!-- Delete -->
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" onsubmit="return confirm('Delete user <?= htmlspecialchars($u['display_name'], ENT_QUOTES) ?> and all their data?')">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:999;align-items:center;justify-content:center;">
    <div class="card" style="width:100%;max-width:400px;margin:24px;">
        <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Reset Password for <span id="resetName"></span></h3>
        <form method="POST">
            <input type="hidden" name="user_id" id="resetUserId">
            <div class="form-group">
                <label>New Password</label>
                <input type="text" name="new_password" placeholder="Enter new password (min 6 chars)" required>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="reset_password" class="btn btn-primary">Save Password</button>
                <button type="button" onclick="closeReset()" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function showReset(id, name) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetName').textContent = name;
    document.getElementById('resetModal').style.display = 'flex';
}
function closeReset() {
    document.getElementById('resetModal').style.display = 'none';
}
document.getElementById('resetModal').addEventListener('click', function(e) {
    if (e.target === this) closeReset();
});
</script>

<?php pageFooter(); ?>
