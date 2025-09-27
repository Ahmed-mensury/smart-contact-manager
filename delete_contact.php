<?php
// Include configuration and helper functions
require_once 'config.php';

// Protect the page so only logged-in users can access it
requireLogin();

// -------------------- DELETE CONTACT -------------------- //

// Check if contact ID is provided in URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: contact_list.php");
    exit;
}

// Get contact ID safely
$contact_id = intval($_GET['id']);

// Delete contact - ensure it belongs to the logged-in user
$stmt = $connection->prepare("DELETE FROM contacts WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $contact_id, $_SESSION['user_id']);

if ($stmt->execute()) {
    $stmt->close();
    header("Location: contact_list.php?message=" . urlencode("Contact deleted successfully"));
    exit;
} else {
    $stmt->close();
    header("Location: contact_list.php?message=" . urlencode("Error deleting contact"));
    exit;
}
?>