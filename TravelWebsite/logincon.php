<?php
// This is the PHP script that runs when the user tries to log in.

// Start the session. We need this to store the user's login status and details.
session_start();

// We need the database connection to check the username and password against the Users table.
include 'db_connect.php';

// Check if the data was sent using the POST method (i.e., the user submitted the form).
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get the username from the form and clean up extra spaces.
    $userEntry = trim($_POST['username']);
    
    // Get the password. We don't clean this yet because we need to check the exact password hash.
    $passEntry = $_POST['password'];

    // 1. Prepare SQL to fetch user details (including RoleID and the saved PasswordHash)
    // We only select the user where the Username matches what the user entered.
    $sqlCheckUser = "SELECT UserID, Username, FullName, PasswordHash, RoleID, Email FROM Users WHERE Username = ?";
    
    // This array holds the username for security (prepared statement).
    $params = array($userEntry);
    
    // Execute the SQL query.
    $userQuery = sqlsrv_query($conn, $sqlCheckUser, $params);

    // If there was an error with the database query, stop and redirect with an error message.
    if ($userQuery === false) {
        error_log("SQL Error during login: " . print_r(sqlsrv_errors(), true));
        header("Location: login.php?status=error&message=" . urlencode("A database error occurred."));
        exit;
    }

    // Get the row of data for the user from the database.
    $userData = sqlsrv_fetch_array($userQuery, SQLSRV_FETCH_ASSOC);

    // 2. Verify password and check for Admin role
    
    // Check if the user was found AND if the entered password matches the saved hash.
    if ($userData && password_verify($passEntry, $userData['PasswordHash'])) {
        
        // --- CRITICAL ROLE CHECK: This is the security step! ---
        
        // Check if the logged-in user's RoleID is NOT equal to 1 (Admin).
        // RoleID = 1 is for Administrators (Users table structure, RoleID 1 is Admin).
        if ($userData['RoleID'] != 1) {
            // Deny access to Staff (RoleID 2) and Customer (RoleID 3)
            header("Location: login.php?status=error&message=" . urlencode("Access denied. Only administrators can log in here."));
            exit;
        }
        // --- END ROLE CHECK ---

        // 3. Successful Admin Login: Set session variables
        
        // Store the user's information in the session so they stay logged in across pages.
        $_SESSION['user_id'] = $userData['UserID'];
        $_SESSION['username'] = $userData['Username'];
        $_SESSION['fullname'] = $userData['FullName'];
        $_SESSION['role_id'] = $userData['RoleID'];
        $_SESSION['email'] = $userData['Email'];

        // Redirect the successful Administrator to the secure dashboard page.
        header("Location: admin/dashboard.php");
        exit;

    } else {
        // If the password did not match OR the username was not found.
        header("Location: login.php?status=error&message=" . urlencode("Invalid username or password."));
        exit;
    }
} else {
    // If the user tried to access this page directly without submitting the form (not a POST request).
    header("Location: login.php");
    exit;
}
?>