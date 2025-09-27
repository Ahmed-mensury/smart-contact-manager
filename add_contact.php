<?php
// ================================
// Add Contact - Smart Contact Manager
// ================================

// Import database configuration and helper functions
require_once 'config.php';

// Ensure only logged-in users can access this page
requireLogin();

// Array to hold validation error messages
$errors = [];

// Check if the form is submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ===============================
    // 1. Collect and sanitize inputs
    // ===============================
    $name       = trim($_POST['name'] ?? '');        // Full Name
    $email      = trim($_POST['email'] ?? '');       // Email Address
    $phone      = trim($_POST['phone'] ?? '');       // Phone Number
    $address    = trim($_POST['address'] ?? '');     // Contact Address
    $created_at = trim($_POST['created_at'] ?? '');  // Date Created

    // ===============================
    // 2. Validate inputs
    // ===============================
    if ($name === '') {
        $errors[] = "Name is required.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required.";
    }
    if ($phone === '') {
        $errors[] = "Phone is required.";
    }
    if ($created_at === '') {
        // If no date provided, use today's date
        $created_at = date('Y-m-d\TH:i');
    }

    // ===============================
    // 3. Insert into database if valid
    // ===============================
    if (empty($errors)) {
        // Prepare SQL query with placeholders - include user_id
        $stmt = $connection->prepare("
            INSERT INTO contacts (user_id, name, email, phone, address, created_at) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        // Bind input values to query (including user_id from session)
        $stmt->bind_param("isssss", $_SESSION['user_id'], $name, $email, $phone, $address, $created_at);

        // Execute query
        if ($stmt->execute()) {
            $stmt->close();
            // Redirect back to dashboard with success message
            header("Location: contact_list.php?message=" . urlencode("Contact added successfully"));
            exit;
        } else {
            // Database error handling
            $errors[] = "Database error: " . $connection->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <title>Add Contact - Smart Contact Manager</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet" 
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    
    <!-- Custom stylesheet -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth">
<div class="container">

    <!-- ========== HEADER ========== -->
    <header>
        <div class="logo">
            <i class="fas fa-address-book"></i>
            <span>Contact Manager</span>
        </div>

        <!-- Navigation -->
        <nav>
            <ul>
                <?php if (isLoggedIn()): ?>
                    <!-- Show when logged in -->
                    <li><a href="add_contact.php"><i class="fas fa-plus-circle"></i> Add Contact</a></li>
                    <li><a href="contact_list.php"><i class="fas fa-list"></i> Dashboard</a></li>
                    <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> 
                        Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                <?php else: ?>
                    <!-- Show when NOT logged in -->
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- ========== FORM CONTAINER ========== -->
    <div class="form-container">
        <h2><i class="fas fa-user-plus"></i> Add New Contact</h2>

        <!-- Error messages -->
        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <ul style="margin-left:18px;">
                    <?php foreach ($errors as $e): ?>
                        <li><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Add Contact Form -->
        <form method="POST" action="">
            <!-- Full Name -->
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter full name" required 
                       value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter email address" required 
                       value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
            </div>

            <!-- Phone -->
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter phone number" required 
                       value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
            </div>

            <!-- Address -->
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" placeholder="Enter full address" rows="3" required><?php 
                    echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
            </div>

            <!-- Created At (Date/Time) -->
            <div class="form-group">
                <label for="created_at">Date Created</label>
                <input type="datetime-local" id="created_at" name="created_at" required
                       value="<?php echo isset($created_at) 
                                    ? htmlspecialchars($created_at) 
                                    : date('Y-m-d\TH:i'); ?>">
            </div>

            <!-- Submit Button -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Contact
                </button>
            </div>
        </form>
    </div>

    <!-- Back links -->
    <div style="text-align:center;margin:30px 0;">
        <a href="javascript:history.back()" class="back-button">
            <i class="fas fa-arrow-left"></i> Go Back
        </a>
        <a href="index.php" class="back-button">
            <i class="fas fa-home"></i> Return to Home
        </a>
    </div>
</div>
</body>
</html>

<?php 
// Close DB connection after everything is done
$connection->close(); 
?>