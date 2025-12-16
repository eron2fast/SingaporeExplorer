<?php
// Start the session to access user data
session_start();

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to the login page if the user is not logged in
    header("Location: ../login.php?status=unauthorized");
    exit;
}

// 2. Check if user has the Admin role (Assuming RoleID 1 is Admin)
if ($_SESSION['role_id'] != 1) {
    header("Location: ../index.php");
    exit;
}
// If both checks pass, the page continues loading.
?>