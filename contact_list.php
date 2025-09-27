<?php
// Include database configuration and functions
require_once 'config.php';

// Protect the page so only logged-in users can access it
requireLogin(); 
?>

<?php
// -------------------- FETCH CONTACTS FROM DATABASE -------------------- //

// SQL query: select only contacts for the logged-in user
$sql = "SELECT id, name, email, phone, address, created_at 
        FROM contacts 
        WHERE user_id = ? 
        ORDER BY created_at DESC";

// Prepare and execute the query
$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

// Store results in an array
$contacts = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $contacts[] = $row; // Add each contact row into the array
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <title>Contact List - Smart Contact Manager</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth contact-list-page">
    <div class="container">

        <!-- -------------------- HEADER + NAVIGATION -------------------- -->
        <header>
            <!-- Logo section -->
            <div class="logo">
                <i class="fas fa-address-book"></i>
                <span>Contact Manager</span>
            </div>

            <!-- Navigation Menu -->
            <nav>
                <ul>
                    <?php if (isLoggedIn()): ?>
                        <!-- Show these links if user is logged in -->
                        <li><a href="add_contact.php"><i class="fas fa-plus-circle"></i> Add Contact</a></li>
                        <li><a href="contact_list.php"><i class="fas fa-list"></i> Dashboard</a></li>
                        <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                        <li><a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)
                        </a></li>
                    <?php else: ?>
                        <!-- Show these links if no user is logged in -->
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </header>

        <!-- -------------------- CONTACT LIST SECTION -------------------- -->
        <div class="form-container">
            <h2><i class="fas fa-list"></i> Your Contacts</h2>
            
            <!-- Welcome message -->
            <div style="text-align:center;margin-bottom:20px;color:#666;">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! 
                Here are your contacts.
            </div>

            <!-- Success message after add/update/delete -->
            <?php if (isset($_GET['message'])): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Show contacts if any exist -->
            <?php if (count($contacts) > 0): ?>
                <div style="margin-bottom:15px;text-align:right;">
                    <strong>Total Contacts: <?php echo count($contacts); ?></strong>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <!-- Display each contact's data safely -->
                            <td><?php echo intval($contact['id']); ?></td>
                            <td><?php echo htmlspecialchars($contact['name']); ?></td>
                            <td><?php echo htmlspecialchars($contact['email']); ?></td>
                            <td><?php echo htmlspecialchars($contact['phone']); ?></td>
                            <td><?php echo htmlspecialchars($contact['address']); ?></td>
                            <td><?php echo htmlspecialchars($contact['created_at']); ?></td>
                            <td>
                                <!-- Action buttons -->
                                <a href="edit_contact.php?id=<?php echo intval($contact['id']); ?>" class="action-link">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="delete_contact.php?id=<?php echo intval($contact['id']); ?>" 
                                   class="action-link" 
                                   onclick="return confirm('Are you sure you want to delete this contact?');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <!-- Message when no contacts are found -->
                <div style="text-align:center;padding:30px;">
                    <i class="fas fa-users" style="font-size:50px;color:#fdbb2d;margin-bottom:20px;"></i>
                    <h3>No contacts found</h3>
                    <p>You haven't added any contacts yet.</p>
                    <a href="add_contact.php" class="btn btn-primary" style="margin-top:20px;">
                        <i class="fas fa-plus"></i> Add Your First Contact
                    </a>
                </div>
            <?php endif; ?>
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