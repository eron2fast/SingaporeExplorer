<?php 
// Get the name of the currently opened PHP file
// This is used to highlight the active navigation link
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Main Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container">

        <!-- Website Brand / Logo -->
        <a class="navbar-brand" href="index.php">✈️ Singapore Explorer</a>

        <!-- Mobile menu toggle button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Collapsible navigation menu -->
        <div class="collapse navbar-collapse" id="navbarNav">

            <!-- Navigation links -->
            <ul class="navbar-nav ms-auto">

                <!-- Home link (active when index.php is open) -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>" 
                       href="index.php">Home</a>
                </li>

                <!-- Destinations link -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($currentPage == 'destinations.php') ? 'active' : ''; ?>" 
                       href="destinations.php">Destinations</a>
                </li>

                <!-- Tour Packages link (also active for custom builder page) -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($currentPage == 'packages.php' || $currentPage == 'custom_builder.php') ? 'active' : ''; ?>" 
                       href="packages.php">Tour Packages</a>
                </li> 

                <!-- Inquiry page link -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($currentPage == 'inquire.php') ? 'active' : ''; ?>" 
                       href="inquire.php">Inquire</a>
                </li>

                <!-- Login / Admin link (covers multiple admin-related pages) -->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($currentPage == 'login.php' || $currentPage == 'admin.php' || $currentPage == 'register.php') ? 'active' : ''; ?>" 
                       href="login.php">Login/Admin</a>
                </li>
            </ul>

            <!-- Weather status display (updated via JavaScript) -->
            <div class="d-flex align-items-center ms-3 me-2 text-white">
                <div id="navbar-weather-status">
                    <span class="badge bg-secondary">Loading Weather...</span>
                </div>
            </div>

        </div>
    </div>
</nav>
