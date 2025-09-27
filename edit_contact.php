<?php
// Include configuration and helper functions
require_once 'config.php';

// Protect the page so only logged-in users can access it
requireLogin();

// Initialize variables
$errors = [];
$contact = null;

// -------------------- FETCH CONTACT TO EDIT -------------------- //

// Check if contact ID is provided in URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: contact_list.php");
    exit;
}

// Get contact ID safely
$contact_id = intval($_GET['id']);

// Fetch contact data - ensure it belongs to the logged-in user
$stmt = $connection->prepare("
    SELECT id, name, email, phone, address, created_at 
    FROM contacts 
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $contact_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

// If contact not found or doesn't belong to user
if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: contact_list.php?message=" . urlencode("Contact not found or access denied"));
    exit;
}

// Get contact data
$contact = $result->fetch_assoc();
$stmt->close();

// -------------------- HANDLE FORM SUBMISSION -------------------- //

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize form data
    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $address    = trim($_POST['address'] ?? '');
    $created_at = trim($_POST['created_at'] ?? '');

    // Validate inputs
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
        $errors[] = "Date created is required.";
    }

    // If no errors, update the contact
    if (empty($errors)) {
        $stmt = $connection->prepare("
            UPDATE contacts 
            SET name = ?, email = ?, phone = ?, address = ?, created_at = ? 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("sssssii", $name, $email, $phone, $address, $created_at, $contact_id, $_SESSION['user_id']);

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: contact_list.php?message=" . urlencode("Contact updated successfully"));
            exit;
        } else {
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
    <title>Edit Contact - Smart Contact Manager</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth">
    <div class="container">

        <!-- -------------------- HEADER + NAVIGATION -------------------- -->
        <header>
            <div class="logo">
                <i class="fas fa-address-book"></i>
                <span>Contact Manager</span>
            </div>

            <nav>
                <ul>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="add_contact.php"><i class="fas fa-plus-circle"></i> Add Contact</a></li>
                        <li><a href="contact_list.php"><i class="fas fa-list"></i> Dashboard</a></li>
                        <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                        <li><a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)
                        </a></li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </header>

        <!-- -------------------- EDIT CONTACT FORM -------------------- -->
        <div class="form-container">
            <h2><i class="fas fa-edit"></i> Edit Contact</h2>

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

            <!-- Edit Contact Form -->
            <form method="POST" action="">
                <!-- Full Name -->
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter full name" required 
                           value="<?php echo isset($name) ? htmlspecialchars($name) : htmlspecialchars($contact['name']); ?>">
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter email address" required 
                           value="<?php echo isset($email) ? htmlspecialchars($email) : htmlspecialchars($contact['email']); ?>">
                </div>

                <!-- Phone -->
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" placeholder="Enter phone number" required 
                           value="<?php echo isset($phone) ? htmlspecialchars($phone) : htmlspecialchars($contact['phone']); ?>">
                </div>

                <!-- Address -->
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" placeholder="Enter full address" rows="3" required><?php 
                        echo isset($address) ? htmlspecialchars($address) : htmlspecialchars($contact['address']); ?></textarea>
                </div>

                <!-- Created At -->
                <div class="form-group">
                    <label for="created_at">Date Created</label>
                    <input type="datetime-local" id="created_at" name="created_at" required
                           value="<?php echo isset($created_at) 
                                        ? htmlspecialchars($created_at) 
                                        : htmlspecialchars(str_replace(' ', 'T', substr($contact['created_at'], 0, 16))); ?>">
                </div>

                <!-- Submit Button -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Contact
                    </button>
                </div>
            </form>
        </div>

        <!-- -------------------- FOOTER NAVIGATION -------------------- -->
        <div style="text-align:center;margin:30px 0;">
            <a href="javascript:history.back()" class="back-button"><i class="fas fa-arrow-left"></i> Go Back</a>
            <a href="index.php" class="back-button"><i class="fas fa-home"></i> Return to Home</a>
        </div>
    </div>
</body>
</html>

<?php
// Close the database connection at the end
$connection->close();
?>