<?php 
// PHP SECTION: This code runs on the server to handle the database connection and searching logic.

// We need to connect to the SQL server to fetch destination details.
include 'db_connect.php'; 

// 1. Initialize variables for searching/filtering
$search_query = ""; // Stores the text the user types into the search box.
$where_clause = ""; // The part of the SQL query that handles filtering (starts empty).
$params = []; // Array to safely hold the search parameters.

// Check if the user submitted a search term via the URL (GET request).
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
    
    // Construct the WHERE clause to look for the search term in either the Name or Description column.
    $where_clause = " WHERE Name LIKE ? OR Description LIKE ?";
    
    // Add the wildcards (%) for the LIKE search.
    $like_param = "%" . $search_query . "%";
    
    // Store the parameter twice because we search two columns (Name and Description).
    $params = [$like_param, $like_param];
}

// 2. SQL to fetch destinations. We dynamically add the $where_clause if a search is active.
$sql = "SELECT DestinationID, Name, Description, ImageUrl FROM Destinations" . $where_clause . " ORDER BY Name";

// Execute the SQL query using the connection and the safe parameters array.
$stmt = sqlsrv_query($conn, $sql, $params);

// Check for a database error during the query execution.
if ($stmt === false) {
    error_log("Destination Read Error: " . print_r(sqlsrv_errors(), true));
    // Set a user-friendly error message.
    $error_message = '<div class="alert alert-danger text-center">Could not retrieve destinations. Database error.</div>';
} else {
    $error_message = '';
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Singapore Destinations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        .destinations-hero {
            /* Sets the background image for the large hero banner on the destination page, with a dark overlay. */
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('images/destination.gif'); 
            background-size: cover;
            background-position: center;
            padding: 100px 0;
            color: white;
            text-align: center;
            border-bottom: 5px solid var(--primary-red); /* Adds a strong red line at the bottom. */
        }
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            text-shadow: 2px 2px 4px #000000;
        }
        /* Uses the accent gold color defined in style.css. */
        .color-accent {
            color: var(--accent-gold); 
        }
        /* Uses the secondary blue color defined in style.css. */
        .text-secondary-blue {
             color: var(--secondary-blue) !important;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">✈️ Singapore Explorer</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="packages.php">Tour Packages</a></li> 
                    <li class="nav-item"><a class="nav-link" href="inquire.php">Inquire</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login/Admin</a></li>
                </ul>
                
                <div class="d-flex align-items-center ms-3 me-2 text-white">
                    <div id="navbar-weather-status">
                        <span class="badge bg-secondary">Loading Weather...</span>
                    </div>
                </div>
                
            </div>
        </div>
    </nav>
    <header class="destinations-hero">
        <div class="container">
            <h1 class="hero-title"><span class="color-accent">EXPLORE</span> SINGAPORE'S GEMS</h1>
            <p class="lead mt-3">From the futuristic Gardens to historic streets, your journey starts here.</p>
        </div>
    </header>
    <main class="container my-5">
        
        <div class="row mb-5 justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="p-4 card-custom shadow-sm"> 
                    <div id="weather-info" class="text-center">
                        <div class="spinner-border text-primary-red" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading Singapore weather...</p>
                    </div>
                </div>
            </div>
        </div>
        
        <h2 class="text-center heading-custom mb-4">All Travel Spots</h2>
        
        <form method="GET" class="mb-5">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search destinations (e.g., Sentosa, Zoo)" value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit" class="btn btn-custom">Search</button>
            </div>
        </form>
        
        <?php echo $error_message; ?>

        <div class="row">
            <?php
            // PHP loop to display each destination card (READ operation)
            // Check if the query worked and returned any results.
            if ($stmt && sqlsrv_has_rows($stmt)) {
                // Loop through each row of data fetched from the database.
                while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                    // Use variables for clean output and safe data handling.
                    $destination_name_url = urlencode($row['Name']); // URL-safe encoding for the link.
                    $image_url = htmlspecialchars($row['ImageUrl']);
                    $name = htmlspecialchars($row['Name']);
                    // Create a short snippet for the description.
                    $description_snippet = htmlspecialchars(substr($row['Description'], 0, 120)) . '...';

                    // Use HEREDOC syntax for clean HTML block output within the PHP loop.
                    echo <<<HTML
<div class="col-lg-4 col-md-6 mb-4">
    <div class="card card-custom shadow-lg h-100">
        <img src="images/{$image_url}" class="card-img-top" alt="{$name}">
        <div class="card-body">
            <h5 class="card-title text-secondary-blue">{$name}</h5>
            <p class="card-text">{$description_snippet}</p>
            <a href="destination_detail.php?name={$destination_name_url}" class="btn btn-sm btn-outline-custom mt-2">View Details & Map</a>
        </div>
    </div>
</div>
HTML;
                }
            } else if (!empty($search_query)) {
                // Message shown if the search found no results.
                echo '<p class="text-center">No destinations found matching "' . htmlspecialchars($search_query) . '".</p>';
            } else {
                // Message shown if the database is empty and no search was performed.
                echo '<p class="text-center">No destinations have been added to the database yet. Use the Admin Panel to add some.</p>';
            }
            ?>
        </div>
        
        <hr class="my-5">
        
        <section class="text-center">
            <h3 class="heading-custom">Need personalized advice?</h3>
            <a href="inquire.php" class="btn btn-custom btn-lg">Contact a Specialist</a>
        </section>
    </main>
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">© 2025 Singapore Explorer</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> 
</body>
</html>