<?php
require_once __DIR__ . '/config/database.php';

$error = '';
$success = false;

$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';

if (!$email || !$token) {
    header('Location: /tcs/login.php');
    exit;
}

$db = getDB();
$validToken = false;

// Verify token
$stmt = $db->prepare("SELECT * FROM password_resets WHERE email = :email");
$stmt->execute(['email' => $email]);
$resetRecord = $stmt->fetch();

if ($resetRecord) {
    if (strtotime($resetRecord['expires_at']) > time()) {
        if (password_verify($token, $resetRecord['token'])) {
            $validToken = true;
        } else {
            $error = 'Invalid token.';
        }
    } else {
        $error = 'This password reset link has expired. Please request a new one.';
    }
} else {
    $error = 'Invalid reset link.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Hash new password and update user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $db->prepare("UPDATE users SET password = :password WHERE email = :email");
        $updateStmt->execute(['password' => $hashedPassword, 'email' => $email]);

        // Delete used token
        $deleteStmt = $db->prepare("DELETE FROM password_resets WHERE email = :email");
        $deleteStmt->execute(['email' => $email]);

        $success = true;
    }
}

$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div style="padding: 80px 0;">
        <div class="form-card">
            <h1>Reset Password</h1>
            
            <?php if ($success): ?>
                <div class="alert alert--success">Your password has been reset successfully.</div>
                <div style="margin-top: 20px;">
                    <a href="/tcs/login.php" class="btn btn--filled" style="display:inline-block; text-align:center; text-decoration:none;">Return to Login</a>
                </div>
            <?php else: ?>
                <p>Please enter your new password below.</p>
                
                <?php if ($error): ?>
                    <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($validToken && !$error): ?>
                    <form method="POST">
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <input type="password" id="password" name="password" required placeholder="••••••••">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                        </div>
                        <button type="submit" class="btn btn--filled">Reset Password</button>
                    </form>
                <?php endif; ?>
                
                <?php if (!$validToken || $error): ?>
                    <div style="margin-top: 20px;">
                        <a href="/tcs/forgot-password.php" class="btn btn--outline" style="display:inline-block; text-align:center; text-decoration:none;">Request New Link</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
