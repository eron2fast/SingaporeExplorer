<?php 
// This checks if the user is logged in and has RoleID 1 (Admin)
include 'auth_check.php'; 
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* CSS for the background image and perfect centering */
        body { 
            /* FALLBACK COLOR: Used if the image path fails */
            background-color: #343a40; 
            
            /* Path from your working login page. If this fails, the path is invalid. */
            background-image: url('../images/destination.gif'); 
            background-size: cover; 
            background-position: center center; 
            background-repeat: no-repeat;
            
            /* === CENTERING BLOCK === */
            display: flex;
            align-items: center; /* Vertically center the content */
            justify-content: center; /* Horizontally center the content */
            
            /* Must occupy the full viewport height */
            min-height: 100vh;
            
            /* Overwrite any default browser/Bootstrap padding/margin */
            margin: 0;
            padding: 0; 
        }
        
        /* The Card is the main centered panel */
        .card {
            max-width: 600px;
            width: 90%; /* Use percentage for responsiveness */
            padding: 40px; 
            /* Slightly transparent white background for readability over the image */
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
            
            /* Prevent Bootstrap's horizontal container margin from conflicting with centering */
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>

<body>
    <div class="card">
        <h1 class="mb-3">Admin Dashboard</h1>
        <p class="lead">Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Administrator'); ?>. You have full system access.</p>
        <hr>

        <h3 class="mb-3">Quick Navigation</h3>
        <div class="list-group">
            <a href="inquiries.php" class="list-group-item list-group-item-action list-group-item-primary">
                <i class="fas fa-calendar-check"></i> Manage All Booking Inquiries
            </a>
        </div>

        <div class="mt-4">
            <a href="../logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>