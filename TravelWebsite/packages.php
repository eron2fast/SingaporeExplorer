<?php 
// PHP SECTION: This code runs on the server to get package data from the database.

// We need to connect to the SQL server to fetch the package details.
include 'db_connect.php'; 

// Fetch all packages from the 'TourPackages' table. We order them by price so they display neatly.
$sql = "SELECT PackageID, Title, Description, DurationDays, PricePHP, FeaturedImage FROM TourPackages ORDER BY PricePHP ASC";

// Execute the SQL query.
$result = sqlsrv_query($conn, $sql);

// Check if the query worked AND if any rows (packages) were found.
$packages_found = ($result && sqlsrv_has_rows($result));
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose Your Tour Package</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">✈️ Singapore Explorer</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link active" href="packages.php">Tour Packages</a></li> 
                    <li class="nav-item"><a class="nav-link" href="inquire.php">Inquire</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login/Admin</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-5">
        <h1 class="text-center heading-custom mb-4">Select Your Singapore Adventure</h1>
        <p class="text-center lead mb-5">Pre-arranged packages designed for the best experience and value, or build your own!</p>
        
        <div class="row mb-5 justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom p-3 shadow-sm text-center">
                    <label for="currency-selector" class="form-label fw-bold">View Prices In:</label>
                    <select class="form-select" id="currency-selector">
                        <option value="PHP" selected>Philippine Peso (₱)</option>
                        <option value="USD">US Dollar ($)</option>
                        <option value="EUR">Euro (€)</option>
                        <option value="GBP">British Pound (£)</option>
                        <option value="AUD">Australian Dollar (A$)</option>
                        <option value="SGD">Singapore Dollar (S$)</option>
                        <option value="JPY">Japanese Yen (¥)</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="row">
            <?php if ($packages_found): ?>
                <?php while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)): 
                    // Get the raw price in PHP. This raw number is stored in a data attribute for JavaScript to use later.
                    $raw_price_php = $row['PricePHP']; 
                    $title = htmlspecialchars($row['Title']);
                    // Format the price nicely for initial display (in PHP Peso).
                    $priceFormatted = '₱' . number_format($raw_price_php, 2);
                    $durationText = $row['DurationDays'] . ' Days';
                ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card card-custom h-100 shadow-lg">
                            <img src="images/<?php echo htmlspecialchars($row['FeaturedImage']); ?>" class="card-img-top" alt="<?php echo $title; ?>">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title heading-custom"><?php echo $title; ?></h5>
                                <p class="card-text flex-grow-1"><?php echo htmlspecialchars($row['Description']); ?></p>
                                
                                <h4 class="text-primary-red mt-2" style="color: var(--primary-red);">
                                    <?php if ($title === 'Design Your Own Adventure'): ?>
                                        Price Varies
                                    <?php else: ?>
                                        <span class="price-convert" data-price-php="<?php echo htmlspecialchars($raw_price_php); ?>">
                                            <?php echo $priceFormatted; ?>
                                        </span>
                                    <?php endif; ?>
                                </h4>
                                <p class="text-secondary-blue fw-bold mb-3"><?php echo $title === 'Design Your Own Adventure' ? 'Flexible Duration' : $durationText; ?></p>
                                
                                <?php if ($title === 'Design Your Own Adventure'): ?>
                                    <a href="custom_builder.php" class="btn btn-custom mt-auto btn-lg">
                                        Design Your Own Adventure
                                    </a>
                                <?php else: ?>
                                    <a href="inquire.php?package=<?php echo urlencode($title); ?>&days=<?php echo $row['DurationDays']; ?>" 
                                        class="btn btn-custom mt-auto">
                                        Book This Package
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php else: ?>
                <p class="text-center">No tour packages available at the moment. Please check back later.</p>
            <?php endif; ?>
        </div>
    </main>
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">© 2025 Singapore Explorer | Project for Web Development | Aaron S. Penus | 09982990224 | pas0321@dlsud.edu.ph</p>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> 
</body>
</html>