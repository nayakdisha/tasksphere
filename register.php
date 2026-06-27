<?php
// register.php - Premium registration page

require_once __DIR__ . '/auth.php';

// If already logged in, redirect to dashboard
requireGuest();

$error = '';
$username = '';
$email = '';

// Process registration postback
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser($username, $email, $password);
        if ($result['success']) {
            // Redirect to login page with success status
            header("Location: login.php?registered=1");
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Join TaskSphere to start organizing, styling, and checking off your daily tasks.">
    <title>TaskSphere - Register</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Style Sheet -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <!-- Floating bubbles for aesthetic visual background -->
        <div class="bubble bubble-1"></div>
        <div class="bubble bubble-2"></div>
        
        <div class="glass-card auth-card">
            <div class="auth-header">
                <div class="logo">
                    <span class="logo-icon">✨</span>
                    <span class="logo-text">TaskSphere</span>
                </div>
                <h2>Create Account</h2>
                <p>Register today to streamline your project workflows</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" id="register-error-alert">
                    <span class="alert-icon">⚠️</span>
                    <span class="alert-text"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" class="auth-form" id="register-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" id="username" name="username" required placeholder="Choose a username" value="<?php echo htmlspecialchars($username); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrapper">
                        <span class="input-icon">✉️</span>
                        <input type="email" id="email" name="email" required placeholder="name@example.com" value="<?php echo htmlspecialchars($email); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="password" name="password" required placeholder="At least 6 characters">
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="register-submit-btn">
                    <span>Create Account</span>
                    <span class="btn-arrow">→</span>
                </button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="login.php" class="auth-link">Log In</a></p>
            </div>
        </div>
    </div>
</body>
</html>
