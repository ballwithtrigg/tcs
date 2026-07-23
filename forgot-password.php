<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if ($email) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        
        if ($stmt->fetch()) {
            // User exists, generate token
            $token = bin2hex(random_bytes(32));
            // Set expiry to 1 hour from now
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Delete any existing tokens for this email
            $db->prepare("DELETE FROM password_resets WHERE email = :email")->execute(['email' => $email]);
            
            // Insert new token
            $stmt = $db->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires_at)");
            $stmt->execute([
                'email' => $email,
                'token' => password_hash($token, PASSWORD_DEFAULT),
                'expires_at' => $expiresAt
            ]);
            
            // Build reset link
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
            $domainName = $_SERVER['HTTP_HOST'];
            $resetLink = $protocol . $domainName . "/tcs/reset-password.php?token=" . $token . "&email=" . urlencode($email);
            
            // Send email via Resend API
            $subject = "Reset your YOURSTORE password";
            $htmlBody = "
                <div style='font-family: Arial, sans-serif; padding: 20px; max-width: 600px; margin: 0 auto;'>
                    <h2>Password Reset Request</h2>
                    <p>We received a request to reset the password for your YOURSTORE account.</p>
                    <p>Click the button below to set a new password. This link will expire in 1 hour.</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$resetLink}' style='background-color: #000; color: #fff; padding: 12px 24px; text-decoration: none; border-radius: 4px; font-weight: bold;'>Reset Password</a>
                    </div>
                    <p style='color: #666; font-size: 12px;'>If you didn't request this, you can safely ignore this email.</p>
                </div>
            ";
            
            send_email($email, $subject, $htmlBody);
            
            $success = "If the email exists in our system, a password reset link has been sent to it.";
        } else {
            // For security, do not reveal if email doesn't exist
            $success = "If the email exists in our system, a password reset link has been sent to it.";
        }
    } else {
        $error = 'Please enter your email address.';
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div style="padding: 80px 0;">
        <div class="form-card">
            <h1>Forgot Password</h1>
            <p>Enter your email address to receive a password reset link.</p>

            <?php if ($error): ?>
                <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert--success"><?= htmlspecialchars($success) ?></div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required placeholder="name@example.com">
                    </div>
                    <button type="submit" class="btn btn--filled">Send Reset Link</button>
                </form>
            <?php endif; ?>

            <div class="form-link">
                Remembered your password? <a href="/tcs/login.php">Sign In</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
