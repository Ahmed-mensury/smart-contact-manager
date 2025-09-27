<?php
// =============================
// config.php
// Centralized configuration file
// Handles DB connection, table setup, default admin, and session handling
// =============================

// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Database connection details ---
$servername = "localhost";   // Database server (usually localhost)
$username   = "root";        // Database username
$password   = "";            // Database password (empty by default in XAMPP/WAMP)
$dbname     = "smart_contact_manager"; // Database name

// --- Create connection object ---
$connection = new mysqli($servername, $username, $password, $dbname);

// --- Check if connection failed ---
if ($connection->connect_error) {
    // Stop execution if DB connection fails
    die("Connection failed: " . $connection->connect_error);
}

// --- Set default charset for security & proper encoding ---
$connection->set_charset("utf8mb4");


// =============================
// USERS TABLE SETUP
// =============================

// Create `users` table if it doesn't already exist
$createTableSQL = "
    CREATE TABLE IF NOT EXISTS users (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,        -- Unique ID for each user
        username VARCHAR(50) NOT NULL UNIQUE,          -- Username (must be unique)
        password_hash VARCHAR(255) NOT NULL,           -- Encrypted password
        email VARCHAR(100) NOT NULL,                   -- User email
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP -- Auto-timestamp when user is created
    )
";

// Run the table creation query and stop script if it fails
if (!$connection->query($createTableSQL)) {
    die("Error creating users table: " . $connection->error);
}


// =============================
// CONTACTS TABLE SETUP
// =============================

// Create `contacts` table if it doesn't exist
$createContactsTableSQL = "
    CREATE TABLE IF NOT EXISTS contacts (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX user_id_index (user_id)
    )
";

// Run the table creation query
if (!$connection->query($createContactsTableSQL)) {
    die("Error creating contacts table: " . $connection->error);
}


// =============================
// DEFAULT ADMIN SETUP
// =============================

// SQL query: Check if admin account already exists
$checkUserSQL = "SELECT id FROM users WHERE username = 'admin'";
$result = $connection->query($checkUserSQL);

// If no admin user found, create a default one
if ($result->num_rows == 0) {
    // Hash the default password ("admin123")
    $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);

    // Insert new admin user into users table
    $insertUserSQL = "
        INSERT INTO users (username, password_hash, email) 
        VALUES ('admin', '$defaultPassword', 'admin@example.com')
    ";
    $connection->query($insertUserSQL);
}


// =============================
// HELPER FUNCTIONS
// =============================

/**
 * Function: requireLogin
 * ----------------------
 * Ensures the user is logged in before accessing a page.
 * If not logged in, redirects them to the login page.
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        // Redirect to login page
        header("Location: login.php");
        exit;
    }
}

/**
 * Function: isLoggedIn
 * --------------------
 * Checks if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Function: redirectIfLoggedIn
 * ----------------------------
 * Redirects to index.php if user is already logged in
 */
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header("Location: index.php");
        exit;
    }
}
?>