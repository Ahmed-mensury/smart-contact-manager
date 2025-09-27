<?php
// ================================
// Smart Contact Manager - Home Page
// ================================

// Import database configuration and functions
require_once 'config.php';

// Make sure the user is logged in before accessing this page
requireLogin();
?>

<?php
// SQL query to get only the logged-in user's contacts
$sql = "SELECT id, name, email, phone, address, created_at 
        FROM contacts 
        WHERE user_id = ?
        ORDER BY created_at DESC";

// Prepare and execute the query
$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

// Count how many contacts are in the table for this user
$contact_count = $result->num_rows;

// Create an array to store the 6 most recent contacts
$recent_contacts = [];

if ($contact_count > 0) {
    $count = 0;

    // Loop through rows and collect contact info
    while ($row = $result->fetch_assoc()) {
        $recent_contacts[] = $row;
        $count++;

        // Stop after 6 contacts
        if ($count >= 6) break;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <!-- Makes the page responsive for all screen sizes -->
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Smart Contact Manager</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet" 
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

    <!-- Custom CSS file -->
    <link rel="stylesheet" href="style.css"/>
</head>

<body class="page-auth">
    <div class="container">

        <!-- ========== HEADER ========== -->
        <header>
            <!-- Logo with icon -->
            <div class="logo">
                <i class="fas fa-address-book"></i>
                <span>Contact Manager</span>
            </div>

            <!-- Navigation Menu -->
            <nav>
                <ul>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Links visible only when user is logged in -->
                        <li><a href="add_contact.php"><i class="fas fa-plus-circle"></i> Add Contact</a></li>
                        <li><a href="contact_list.php"><i class="fas fa-list"></i> Dashboard</a></li>
                        <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                    <?php else: ?>
                        <!-- Links visible only when user is NOT logged in -->
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </header>

        <!-- ========== HERO SECTION ========== -->
        <section class="hero">
            <h1>Welcome to Smart Contact Manager</h1>
            <p>
                Efficiently manage all your contacts in one place. 
                You currently have 
                <strong><?php echo intval($contact_count); ?></strong> 
                contacts in your database.
            </p>
        </section>

        <!-- ========== FEATURES SECTION ========== -->
        <section class="features">
            <!-- Feature 1 -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-database"></i></div>
                <h3>Total Contacts</h3>
                <p><?php echo intval($contact_count); ?> contacts stored</p>
            </div>

            <!-- Feature 2 -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-check-circle"></i></div>
                <h3>System Status</h3>
                <p>Database connection: <span style="color: #4CAF50;">Active</span></p>
            </div>

            <!-- Feature 3 -->
            <div class="feature-card">
                <div class="feature-icon"><i class="fas fa-bolt"></i></div>
                <h3>Quick Actions</h3>
                <p>Add, search, or manage your contacts</p>
            </div>
        </section>

        <br>

        <!-- ========== CONTACT SECTION ========== -->
        <section id="contact" class="contact-section">
            <h2>Contact Me</h2>

            <!-- Contact Info -->
            <div class="contact-info">

                <!-- Email -->
                <div class="contact-item">
                    <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <h3>Email</h3>
                        <p>Ahmedmensur61@gmail.com</p>
                    </div>
                </div>

                <!-- Phone -->
                <div class="contact-item">
                    <div class="contact-icon"><i class="fas fa-phone"></i></div>
                    <div>
                        <h3>Phone</h3>
                        <p>+251962613923</p>
                    </div>
                </div>

                <!-- Address -->
                <div class="contact-item">
                    <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <h3>Address</h3>
                        <p>MarMarsa, DireDawa City</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== FOOTER ========== -->
        <footer>
            <p>
                &copy; <?php echo date('Y'); ?> Smart Contact Manager. All rights reserved. 
                | Database: <?php echo htmlspecialchars($dbname); ?> 
                | Contacts: <?php echo intval($contact_count); ?>
            </p>
        </footer>
    </div>
</body>
</html>

<?php 
// Close the database connection to free resources
$connection->close(); 
?>