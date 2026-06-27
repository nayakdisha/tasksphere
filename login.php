<?php
// login.php - Premium login page

require_once __DIR__ . '/auth.php';

// If already logged in, redirect to dashboard
requireGuest();

$error = '';
$success = '';

// Check if redirected with success from registration
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success = 'Registration successful! You can now log in.';
}

// Process login postback
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = $_POST['username_or_email'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = loginUser($usernameOrEmail, $password);
    if ($result['success']) {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Log in to TaskSphere to organize, manage, and complete your tasks efficiently.">
    <title>TaskSphere - Log In</title>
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
                <h2>Welcome Back</h2>
                <p>Enter your credentials to access your dashboard</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" id="login-error-alert">
                    <span class="alert-icon">⚠️</span>
                    <span class="alert-text"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success" id="login-success-alert">
                    <span class="alert-icon">✅</span>
                    <span class="alert-text"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form" id="login-form">
                <div class="form-group">
                    <label for="username_or_email">Username or Email</label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" id="username_or_email" name="username_or_email" required placeholder="Enter username or email" value="<?php echo htmlspecialchars($usernameOrEmail ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="password">Password</label>
                    </div>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="password" name="password" required placeholder="Enter password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="login-submit-btn">
                    <span>Log In</span>
                    <span class="btn-arrow">→</span>
                </button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php" class="auth-link">Create Account</a></p>
            </div>
        </div>
    </div>
</body>
</html>
