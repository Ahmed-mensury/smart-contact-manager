<?php
// Include configuration file (database connection, session, etc.)
require_once 'config.php';

// Protect the page so only logged-in users can access it
requireLogin();
?>

<?php
// -------------------- SEARCH CONTACTS -------------------- //

// Store search term and results array
$search_term = '';
$results = [];

// If search query is submitted via GET
if (isset($_GET['search'])) {
    // Clean input by trimming spaces
    $search_term = trim($_GET['search']);

    if (!empty($search_term)) {
        // Add wildcards (%) for partial matching in SQL
        $like = '%' . $search_term . '%';

        // Prepared statement to prevent SQL injection - include user_id check
        $stmt = $connection->prepare("
            SELECT id, name, email, phone, address, created_at 
            FROM contacts 
            WHERE user_id = ? AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)
            ORDER BY created_at DESC
        ");

        // Bind parameters (isss = integer, string, string, string)
        $stmt->bind_param("isss", $_SESSION['user_id'], $like, $like, $like);

        // Execute query
        $stmt->execute();

        // Fetch results into associative array
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $results[] = $row;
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
    <title>Search Contacts - Smart Contact Manager</title>

    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="page-auth">
    <div class="container">

        <!-- -------------------- HEADER + NAVIGATION -------------------- -->
        <header>
            <!-- Logo -->
            <div class="logo">
                <i class="fas fa-address-book"></i>
                <span>Contact Manager</span>
            </div>

            <!-- Navigation -->
            <nav>
                <ul>
                    <?php if (isLoggedIn()): ?>
                        <!-- Links visible to logged-in users -->
                        <li><a href="add_contact.php"><i class="fas fa-plus-circle"></i> Add Contact</a></li>
                        <li><a href="contact_list.php"><i class="fas fa-list"></i> Dashboard</a></li>
                        <li><a href="search.php"><i class="fas fa-search"></i> Search</a></li>
                        <li><a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)
                        </a></li>
                    <?php else: ?>
                        <!-- Links visible to guests -->
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </header>

        <!-- -------------------- SEARCH FORM -------------------- -->
        <div class="form-container">
            <h2><i class="fas fa-search"></i> Search Your Contacts</h2>

            <div class="search-form">
                <!-- Search form sends query via GET -->
                <form method="GET" action="search.php">
                    <div class="form-group">
                        <input type="text" name="search" 
                               placeholder="Search by name, email or phone" 
                               value="<?php echo htmlspecialchars($search_term); ?>">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- -------------------- SEARCH RESULTS -------------------- -->
            <?php if ($search_term !== ''): ?>
                <?php if (count($results) > 0): ?>
                    <!-- If results found -->
                    <h3 style="margin:30px 0 20px;">
                        Search Results for "<?php echo htmlspecialchars($search_term); ?>"
                    </h3>
                    <p style="margin-bottom:15px;"><strong>Found: <?php echo count($results); ?> contact(s)</strong></p>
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
                            <?php foreach ($results as $contact): ?>
                            <tr>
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
                    <!-- If no results found -->
                    <div style="text-align:center;padding:30px;">
                        <i class="fas fa-search" style="font-size:50px;color:#fdbb2d;margin-bottom:20px;"></i>
                        <h3>No contacts found</h3>
                        <p>No contacts match your search for "<?php echo htmlspecialchars($search_term); ?>"</p>
                        <a href="add_contact.php" class="btn btn-primary" style="margin-top:20px;">
                            <i class="fas fa-plus"></i> Add New Contact
                        </a>
                    </div>
                <?php endif; ?>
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