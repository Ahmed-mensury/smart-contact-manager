<?php
// =============================
// REGISTER PAGE
// =============================

// Include configuration (DB connection + session start)
require_once 'config.php';

// -----------------------------
// Step 1: Redirect if already logged in
// -----------------------------
redirectIfLoggedIn();

// -----------------------------
// Step 2: Handle form submission
// -----------------------------

$errors = []; // Store validation errors
$success_message = '';

// Check if the request came via POST (form submitted)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form inputs safely
    $username         = trim($_POST['username'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // -----------------------------
    // Step 2.1: Validate input fields
    // -----------------------------

    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores.";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required.";
    }

    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    // -----------------------------
    // Step 2.2: Check if username/email already exists
    // -----------------------------
    if (empty($errors)) {
        // Check for duplicate username
        $stmt = $connection->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Check which one is duplicate
            $stmt->close();
            $stmt = $connection->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = "Username already taken.";
            } else {
                $errors[] = "Email already registered.";
            }
        } else {
            // -----------------------------
            // Step 2.3: Save new user
            // -----------------------------

            // Securely hash the password before storing
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user into the database
            $stmt = $connection->prepare(
                "INSERT INTO users (username, password_hash, email) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $username, $password_hash, $email);

            // If saved successfully
            if ($stmt->execute()) {
                $stmt->close();
                // Redirect to login page with success message
                header("Location: login.php?message=" . urlencode("Registration successful! Please login."));
                exit;
            } else {
                // Database error during insert
                $errors[] = "Database error: " . $connection->error;
            }
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <title>Register - Smart Contact Manager</title>
    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth">
<div class="container">

    <!-- Header Section -->
    <header>
        <div class="logo"><i class="fas fa-address-book"></i><span>Contact Manager</span></div>
        <nav>
            <ul>
                <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
            </ul>
        </nav>
    </header>

    <!-- Registration Form -->
    <div class="form-container">
        <h2><i class="fas fa-user-plus"></i> Create Account</h2>

        <!-- Show validation errors if any -->
        <?php if (!empty($errors)): ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i>
                <ul style="margin-left:18px;">
                    <?php foreach ($errors as $e): ?>
                        <li><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form method="POST" action="">
            <!-- Username Field -->
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Choose a username (min 3 characters)" 
                    required 
                    value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
            </div>

            <!-- Email Field -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    placeholder="Enter your email" 
                    required 
                    value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
            </div>

            <!-- Password Field -->
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="Choose a password (min 6 characters)" 
                    required>
            </div>

            <!-- Confirm Password Field -->
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input 
                    type="password" 
                    id="confirm_password" 
                    name="confirm_password" 
                    placeholder="Confirm your password" 
                    required>
            </div>

            <!-- Register Button -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </div>
        </form>
        
        <!-- Link to Login -->
        <div style="text-align:center;margin-top:20px;">
            <p>Already have an account? 
                <a href="login.php" style="color:#fdbb2d;">Login here</a>
            </p>
        </div>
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
// Close DB connection at the end
$connection->close(); 
?>