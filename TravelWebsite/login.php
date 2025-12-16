<?php 
// This PHP code runs first. It starts a new user session or resumes an existing one.
// Sessions are used to track if the user (admin) is logged in across different pages.
session_start();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        /* This CSS block centers the login form vertically and horizontally on the screen and sets the background image. */
        body { 
            background-image: url('images/hero-singapore2.jpg'); /* Sets the image */
            background-size: cover; 
            background-position: center center; 
            background-repeat: no-repeat;
            display: flex;
            align-items: center; /* Centers items vertically */
            justify-content: center; /* Centers items horizontally */
            min-height: 100vh; /* Ensures it takes up the full screen height */
            margin: 0;
            padding: 20px;
        }
        
        /* This sets the style for the white box that holds the login form. */
        .container-sm {
            max-width: 400px; /* Makes the login box small and neat */
            padding: 30px;
            background-color: rgba(255, 255, 255, 0.95); /* Semi-transparent white background */
            border-radius: 15px; /* Gives it rounded corners */
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); /* Adds a shadow to make it stand out */
        }
    </style>
</head>

<body>
    <div class="container-sm">
        <h2 class="text-center heading-custom">Administrator Login</h2>

        <?php 
            // This PHP code checks if a 'status' was sent in the URL (e.g., after logging out or a failed login attempt).
            if (isset($_GET['status'])) {
                $status_message = '';
                
                // If status is 'success' (e.g., after a successful logout, ready to log in again).
                if ($_GET['status'] == 'success') {
                    $status_message = 'Please log in with your credentials.';
                } 
                // If status is 'failed' or 'error' (e.g., wrong username/password).
                elseif ($_GET['status'] == 'failed' || $_GET['status'] == 'error') {
                    // Gets the specific error text if it was provided in the URL.
                    $error_msg = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'Login failed. Invalid credentials or access denied.';
                    $status_message = $error_msg;
                } 
                // If status is 'unauthorized' (e.g., trying to access the admin page without logging in).
                elseif ($_GET['status'] == 'unauthorized') {
                    $status_message = 'You must be logged in as an Administrator to view that page.';
                }

                // If we have any message, display it inside an alert box.
                if (!empty($status_message)) {
                    // Determines the alert color (green for success, red for errors).
                    $alert_class = ($_GET['status'] == 'success') ? 'alert-success' : 'alert-danger';
                    echo '<div class="alert ' . $alert_class . ' text-center" role="alert">' . $status_message . '</div>';
                }
            }
        ?>
        <form action="logincon.php" method="POST">
            <div class="mb-3">
                <label for="usernameInput" class="form-label">Username</label>
                <input type="text" class="form-control" id="usernameInput" name="username" required>
            </div>

            <div class="mb-4">
                <label for="passwordInput" class="form-label">Password</label>
                <input type="password" class="form-control" id="passwordInput" name="password" required>
            </div>

            <button type="submit" class="btn btn-custom w-100 mb-3 p-2">Admin Login</button>
        </form>
        <div class="text-center mt-3">
            <a href="index.php" class="btn btn-sm btn-outline-custom" style="border-radius:20px;">← Back to Home</a>
        </div>
    </div>
</body>
</html>