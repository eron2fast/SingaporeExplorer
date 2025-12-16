<?php 
// PHP SECTION: This part runs on the server before the webpage is sent to the user.

// We need to connect to the database first! This file has the login info for my SQL server.
include 'db_connect.php'; 
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Singapore Explorer - Home</title>
    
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
                    <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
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
    <header class="home-hero">
        <div class="container">
            <h1 class="display-2">
                <span class="hero-accent-1">CITY LIGHTS:</span> 
                <span class="hero-accent-2">BIG ADVENTURES!</span>
            </h1>
            <p class="lead text-white-75 mt-4 mb-5">
                Discover thrilling activities, stunning architecture, and hidden culinary gems in the heart of Southeast Asia.
            </p>
            <a href="destinations.php" class="btn btn-custom btn-lg">Start Your Journey</a>
        </div>
    </header>
    <main class="container my-5">
        <h2 class="text-center mb-5 heading-custom">Featured Destinations</h2>
        
        <div class="row" id="featured-destinations">
            
            <div class="col-lg-3 col-md-6 mb-4 featured-card-item">
                <div class="card card-custom h-100 shadow-lg">
                    <img src="images/mbs.jpg" class="card-img-top" alt="Marina Bay Sands">
                    <div class="card-body">
                        <h5 class="card-title heading-custom">Marina Bay Sands</h5>
                        <p class="card-text text-muted">The iconic triple tower hotel featuring the world-famous SkyPark and infinity pool.</p>
                        <a href="destination_detail.php?name=Marina Bay Sands" class="btn btn-sm btn-outline-custom mt-2">View Details</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4 featured-card-item">
                <div class="card card-custom h-100 shadow-lg">
                    <img src="images/sentosa.jpg" class="card-img-top" alt="Sentosa Island">
                    <div class="card-body">
                        <h5 class="card-title heading-custom">Sentosa Island</h5>
                        <p class="card-text text-muted">Singapore's primary entertainment hub with Universal Studios and beautiful beaches.</p>
                        <a href="destination_detail.php?name=Sentosa Island" class="btn btn-sm btn-outline-custom mt-2">View Details</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4 featured-card-item">
                <div class="card card-custom h-100 shadow-lg">
                    <img src="images/jewel_changi.jpg" class="card-img-top" alt="Jewel Changi Airport">
                    <div class="card-body">
                        <h5 class="card-title heading-custom">Jewel Changi Airport</h5>
                        <p class="card-text text-muted">Experience the Rain Vortex, the world's tallest indoor waterfall, and vast retail.</p>
                        <a href="destination_detail.php?name=Jewel Changi Airport" class="btn btn-sm btn-outline-custom mt-2">View Details</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-4 featured-card-item">
                <div class="card card-custom h-100 shadow-lg">
                    <img src="images/merlion_park.jpg" class="card-img-top" alt="Merlion Park">
                    <div class="card-body">
                        <h5 class="card-title heading-custom">Merlion Park</h5>
                        <p class="card-text text-muted">A must-see spot featuring Singapore's half-lion, half-fish national mascot.</p>
                        <a href="destination_detail.php?name=Merlion Park" class="btn btn-sm btn-outline-custom mt-2">View Details</a>
                    </div>
                </div>
            </div>
        </div>
        
        <hr class="my-5">

        <section class="text-center">
             <h3 class="heading-custom">Ready to plan your trip?</h3>
             <p>Send us an inquiry and let's get started!</p>
             <a href="packages.php" class="btn btn-custom btn-lg">Explore Tour Packages</a>
        </section>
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