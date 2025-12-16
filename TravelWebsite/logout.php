<?php
// This is the PHP script that runs when an administrator clicks the "Logout" link.

// Start the session. We must do this before we can clear or destroy it.
session_start();

// Unset all session variables. This clears any stored user data (like user_id, username, role_id, etc.) 
// It's like emptying the contents of the user's session storage.
$_SESSION = array();

// Destroy the session entirely. This stops the session from existing on the server.
session_destroy();

// Redirect the user back to the login page. We can optionally add a 'success' status to display a friendly message.
header("Location: login.php?status=success&message=" . urlencode("You have been successfully logged out."));
exit; // Always call exit after a header redirect to stop the rest of the script from executing.
?>