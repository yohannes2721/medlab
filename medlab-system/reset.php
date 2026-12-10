<?php
/**
 * ONE-TIME admin password reset utility.
 * DELETE THIS FILE immediately after use!
 * Access: http://localhost/medlab-system/reset.php
 */

require_once __DIR__ . '/laboratory-management-system/config/database.php';

// ── Handle form submission ──────────────────────────────────
$message = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username    = trim($_POST['username']    ?? 'admin');
    $newPassword = trim($_POST['newPassword'] ?? '');

    if (strlen($newPassword) < 6) {
        $message = 'Password must be at least 6 characters.';
        $msgType = 'error';
    } else {
        try {
            $db   = getDB();
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = :h WHERE username = :u");
            $ok   = $stmt->execute([':h' => $hash, ':u' => $username]);

            if ($ok && $stmt->rowCount() > 0) {
                $message = "✅ Password for <strong>" . htmlspecialchars($username) . "</strong> has been reset to: <strong>" . htmlspecialchars($newPassword) . "</strong>";
                $msgType = 'success';
            } else {
                $message = "❌ User \"" . htmlspecialchars($username) . "\" not found in database.";
                $msgType = 'error';
            }
        } catch (Throwable $e) {
            $message = "❌ Database error: " . htmlspecialchars($e->getMessage());
            $msgType = 'error';
        }
    }
}

// ── Get all users for dropdown ──────────────────────────────
$users = [];
try {
    $db    = getDB();
    $users = $db->query("SELECT username, full_name, role FROM users ORDER BY role, full_name")->fetchAll();
} catch (Throwable $e) {
    // DB not connected yet
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Password Reset Utility — MedLab</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',sans-serif;background:#0d1b2e;color:#e8f4fd;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.box{background:#112240;border:1px solid #1e3a5f;border-radius:16px;width:100%;max-width:480px;padding:36px 32px;box-shadow:0 24px 64px rgba(0,0,0,.6)}
h1{font-size:1.3rem;font-weight:700;margin-bottom:6px;color:#00d4ff}
.sub{font-size:.85rem;color:#7a9bb5;margin-bottom:24px}
.warning{background:rgba(255,71,87,.1);border:1px solid rgba(255,71,87,.3);color:#ff6b7a;padding:12px 16px;border-radius:8px;font-size:.85rem;margin-bottom:20px}
.warning strong{display:block;margin-bottom:4px}
label{display:block;font-size:.83rem;font-weight:600;color:#7a9bb5;margin-bottom:6px}
select,input{width:100%;padding:11px 14px;background:#0d1b2e;border:1px solid #1e3a5f;border-radius:8px;color:#e8f4fd;font-size:.9rem;margin-bottom:16px;font-family:inherit}
select:focus,input:focus{outline:none;border-color:#00d4ff}
button{width:100%;padding:12px;background:linear-gradient(135deg,#00d4ff,#0099cc);color:#0d1b2e;border:none;border-radius:8px;font-weight:700;font-size:.95rem;cursor:pointer}
button:hover{opacity:.9}
.msg{padding:14px 16px;border-radius:8px;font-size:.88rem;margin-bottom:20px}
.msg.success{background:rgba(0,230,118,.1);border:1px solid rgba(0,230,118,.3);color:#00e676}
.msg.error{background:rgba(255,71,87,.1);border:1px solid rgba(255,71,87,.3);color:#ff6b7a}
.back{display:block;text-align:center;margin-top:16px;color:#7a9bb5;font-size:.85rem;text-decoration:none}
.back:hover{color:#00d4ff}
.users-table{width:100%;border-collapse:collapse;font-size:.8rem;margin-top:20px}
.users-table th{background:#0d1b2e;padding:8px 10px;text-align:left;color:#7a9bb5;border-bottom:1px solid #1e3a5f}
.users-table td{padding:8px 10px;border-bottom:1px solid #1e3a5f}
.badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:600}
.badge-admin{background:rgba(255,211,42,.12);color:#ffd32a}
.badge-tech{background:rgba(0,212,255,.12);color:#00d4ff}
.badge-res{background:rgba(123,97,255,.12);color:#7b61ff}
.badge-pat{background:rgba(0,230,118,.12);color:#00e676}
</style>
</head>
<body>
<div class="box">
    <h1>🔑 Password Reset Utility</h1>
    <p class="sub">MedLab — Tibebe Ghion Hospital</p>

    <div class="warning">
        <strong>⚠️ Security Warning</strong>
        Delete this file immediately after use! It allows password reset without authentication.
    </div>

    <?php if ($message): ?>
    <div class="msg <?= $msgType ?>">
        <?= $message ?>
        <?php if ($msgType === 'success'): ?>
        <br><br>
        <a href="/medlab-system/laboratory-management-system/index.php" style="color:#00e676;font-weight:600">→ Go to Login Page</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <label>Select User</label>
        <select name="username">
            <?php if (empty($users)): ?>
                <option value="admin">admin (Admin)</option>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                <option value="<?= htmlspecialchars($u['username']) ?>">
                    <?= htmlspecialchars($u['username']) ?> — <?= htmlspecialchars($u['full_name']) ?> (<?= htmlspecialchars($u['role']) ?>)
                </option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>

        <label>New Password (min. 6 characters)</label>
        <input type="text" name="newPassword" placeholder="Enter new password" value="admin123">

        <button type="submit">Reset Password</button>
    </form>

    <?php if (!empty($users)): ?>
    <table class="users-table">
        <thead>
            <tr><th>Username</th><th>Full Name</th><th>Role</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <?php
            $badgeClass = match(strtolower($u['role'])) {
                'admin'       => 'badge-admin',
                'technician'  => 'badge-tech',
                'researcher'  => 'badge-res',
                default       => 'badge-pat',
            };
            ?>
            <tr>
                <td><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['full_name']) ?></td>
                <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($u['role']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <a href="/medlab-system/laboratory-management-system/index.php" class="back">← Back to Login</a>
</div>
</body>
</html>
