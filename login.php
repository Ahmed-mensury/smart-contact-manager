<?php
// =============================
// LOGIN PAGE
// =============================

// Include configuration (contains DB connection + session start)
require_once 'config.php';

// -----------------------------
// Step 1: Redirect if already logged in
// -----------------------------
redirectIfLoggedIn();

// -----------------------------
// Step 2: Handle form submission
// -----------------------------

$errors = []; // Array to store validation or login errors

// Check if the request is a POST (form submitted)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get username & password from the form safely
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validate inputs
    if (empty($username)) $errors[] = "Username is required.";
    if (empty($password)) $errors[] = "Password is required.";

    // If no validation errors, proceed to check user credentials
    if (empty($errors)) {
        // Prepare SQL to fetch user data securely
        $stmt = $connection->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        // Check if exactly one user was found
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify password using PHP's password_verify()
            if (password_verify($password, $user['password_hash'])) {
                // Success: Save user info in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                // Regenerate session ID for security
                session_regenerate_id(true);

                // Redirect to home page
                header("Location: index.php");
                exit;
            } else {
                // Password does not match
                $errors[] = "Invalid username or password.";
            }
        } else {
            // Username not found in database
            $errors[] = "Invalid username or password.";
        }

        // Close statement
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <title>Login - Smart Contact Manager</title>
    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <!-- Custom stylesheet -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth">
<div class="container">

    <!-- Header Section -->
    <header>
        <div class="logo"><i class="fas fa-address-book"></i><span>Contact Manager</span></div>
        <nav>
            <ul>
                <?php if (isLoggedIn()): ?>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Login Form Section -->
    <div class="form-container">
        <h2><i class="fas fa-sign-in-alt"></i> Login to Your Account</h2>

        <!-- Display error messages if there are any -->
        <?php if (!empty($errors)): ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i>
                <ul style="margin-left:18px;">
                    <?php foreach ($errors as $e): ?>
                        <li><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Success message after registration -->
        <?php if (isset($_GET['message'])): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="">
            <!-- Username Field -->
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Enter your username" 
                    required 
                    value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
            </div>

            <!-- Password Field -->
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="Enter your password" 
                    required>
            </div>

            <!-- Submit Button -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </div>
        </form>
        
        <!-- Register Link -->
        <div style="text-align:center;margin-top:20px;">
            <p>Don't have an account? 
                <a href="register.php" style="color:#fdbb2d;">Register here</a>
            </p>
        </div>
        
        <!-- Demo Credentials 
        <div style="text-align:center;margin-top:15px;padding:10px;background:#f8f9fa;border-radius:5px;">
            <p style="margin:0;font-size:0.9em;color:#666;">
               <strong>Demo:</strong> admin / admin123
            </p>
        </div>-->
    </div>

    <!-- Footer Navigation -->
    <div style="text-align:center;margin:30px 0;">
        <a href="index.php" class="back-button">
            <i class="fas fa-home"></i> Return to Home
        </a>
    </div>
</div>
</body>
</html>

<?php 
// Close the database connection at the end
$connection->close(); 
?>