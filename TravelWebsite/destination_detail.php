<?php 
// This file displays detailed information, a map, and travel estimates for a single destination.

// We need the database connection to find the details of the destination.
include 'db_connect.php'; 

// =======================================================
// --- 1. CURRENCY CONFIGURATION & API FETCH (PHP Logic) ---
// =======================================================

// API Key is required to securely fetch live exchange rates from the server side.
$api_key = "6f39d12a46758e6976502200"; 
// All taxi fares are calculated based on the Singapore Dollar (SGD).
$base_currency = 'SGD'; 

// The list of currencies we want to fetch and display.
$target_currencies = ['PHP', 'USD', 'EUR', 'GBP', 'AUD', 'SGD', 'JPY'];

// Function to safely call the external Exchange Rate API.
function fetch_exchange_rates($api_key, $base_currency, $target_currencies) {
    
    // Define a failsafe set of rates to use if the API call fails (prevents crashing).
    $failsafe_rates = array_fill_keys($target_currencies, 1.00); 
    $failsafe_rates[$base_currency] = 1.00;
    
    // Security Check: If the API key is missing, return the failsafe rates.
    if (empty($api_key)) {
        error_log("API key missing. Returning failsafe exchange rates.");
        return $failsafe_rates;
    }
    
    // API URL using ExchangeRate-API structure (Requests rates based on SGD).
    $api_url = "https://v6.exchangerate-api.com/v6/{$api_key}/latest/{$base_currency}";
    
    // Initialize cURL for a server-side HTTP request (secure way to call APIs).
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Check if the API call was successful (HTTP code 200).
    if ($http_code != 200 || !$response) {
        error_log("Exchange Rate API failed: HTTP {$http_code} or no response. Returning failsafe rates.");
        return $failsafe_rates;
    }

    $data = json_decode($response, true);

    // Process the API response.
    if (isset($data['conversion_rates'])) {
        $rates = [];
        // Filter the full list to only include our 7 target currencies.
        foreach ($target_currencies as $currency) {
            if (isset($data['conversion_rates'][$currency])) {
                $rates[$currency] = $data['conversion_rates'][$currency];
            }
        }
        // Ensure every target currency has a rate (even if it's the failsafe rate).
        foreach ($target_currencies as $currency) {
             if (!isset($rates[$currency])) {
                 $rates[$currency] = $failsafe_rates[$currency];
             }
        }
        return $rates;
    }
    
    return $failsafe_rates; // Return failsafe if the JSON structure is wrong.
}

// Execute the API fetch function and store the rates.
$exchange_rates = fetch_exchange_rates($api_key, $base_currency, $target_currencies);

// =======================================================
// --- 2. DATABASE FETCH LOGIC (Using SQL Server) ---
// =======================================================

// Simple check to prevent errors when trying to include files that don't exist.
if (!file_exists('header.php')) {
    file_put_contents('header.php', '');
}
if (!file_exists('footer.php')) {
    file_put_contents('footer.php', '');
}

// Get the destination name from the URL (passed from destinations.php).
$destination_name = isset($_GET['name']) ? trim($_GET['name']) : '';

// If the name is empty, redirect back to the list page.
if (empty($destination_name)) {
    header('Location: destinations.php');
    exit;
}

// SQL query to get all details for the single destination.
$sql = "SELECT Name, Description, ImageUrl, Latitude, Longitude, PriceRange, InterestingFacts FROM Destinations WHERE Name = ?";
$params = [$destination_name]; // Use the name as the search parameter.
$stmt = sqlsrv_query($conn, $sql, $params);
$destination = null;

// Error handling for database query failure.
if ($stmt === false) {
    echo "<h1>CRITICAL SQL ERROR:</h1>";
    die(print_r(sqlsrv_errors(), true));
}

// Fetch the single row of destination data.
if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $destination = $row;
    // Store key map data safely for use in JavaScript.
    $center_lat = htmlspecialchars($destination['Latitude']);
    $center_lng = htmlspecialchars($destination['Longitude']);
    $price_display = htmlspecialchars($destination['PriceRange']); 
    $interesting_facts = htmlspecialchars($destination['InterestingFacts']);
} else {
    // If no destination was found with that name, redirect back.
    header('Location: destinations.php');
    exit;
}

// Google Maps API Key is defined here (public key, safer to include in HTML).
$google_api_key = "AIzaSyBKomKmQ0KDgEOuKXnclSU5z3n6pqAmZ78"; 
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($destination['Name']); ?> Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
    
    <script async defer 
            src="https://maps.googleapis.com/maps/api/js?key=<?php echo $google_api_key; ?>&libraries=places&callback=initMap">
    </script>
</head>

<body>
    <?php include 'header.php'; ?> 

    <main class="container my-5">
        <div class="row">
            <div class="col-12">
                <h1 class="heading-custom mb-3"><?php echo htmlspecialchars($destination['Name']); ?></h1>
                <p class="lead text-muted"><?php echo htmlspecialchars($destination['Description']); ?></p>
                <hr>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-5 mb-4">
                <img src="images/<?php echo htmlspecialchars($destination['ImageUrl']); ?>" class="img-fluid rounded shadow-lg mb-4" alt="<?php echo htmlspecialchars($destination['Name']); ?>">
                
                <div class="p-4 card-custom shadow-sm">
                    <h4 class="heading-custom">Key Information</h4>
                    
                    <p class="fw-bold mb-1">Price Range (Per Person):</p>
                    <h3 class="text-primary-red"><?php echo $price_display; ?></h3>

                    <p class="fw-bold mt-3 mb-1">Most Interesting Facts:</p>
                    <p><?php echo nl2br($interesting_facts); ?></p>
                    
                </div>
            </div>

            <div class="col-lg-7 mb-4">
                <h3 class="heading-custom mb-3">Location & Directions</h3>
                <div id="map"></div> 
                
                <div class="p-4 card-custom shadow-sm">
                    <h4 class="heading-custom mb-3">Estimate Travel Time & Fare</h4>
                    <p>Where are you traveling from?</p>

                    <div class="input-group mb-3">
                        <input type="text" id="origin-input" class="form-control" placeholder="Enter your starting location (e.g., Changi Airport)">
                        <button class="btn btn-custom" type="button" id="calculate-route-btn">Get Route</button>
                    </div>

                    <div id="route-details" class="mt-3">
                        <p class="text-muted">Select an origin and click 'Get Route' for travel time and distance.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?> 
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> 

    <script>
        // Exchange rates passed LIVE from PHP (Securely JSON encoded).
        const EXCHANGE_RATES = <?php echo json_encode($exchange_rates); ?>; 
        const BASE_CURRENCY = 'SGD';
        const TAXI_RATE_PER_KM_SGD = 1.40; // Base taxi rate used for calculation in Singapore Dollars.
        
        // State variables to hold the route results globally.
        let currentFareSGD = 0;
        let currentDistanceText = ''; 
        let currentDurationText = ''; 
        
        // Utility function to format and convert currency. This uses the rates fetched by PHP.
        function formatAndConvertCurrency(amountSGD, targetCurrency) {
            // Get the rate against SGD (the base currency)
            const rate = EXCHANGE_RATES[targetCurrency] || 1.0; 
            const convertedAmount = amountSGD * rate;
            
            let locale = 'en-US';
            let symbol = targetCurrency;

            // Define locales for better formatting (e.g., PHP currency symbol position).
            switch (targetCurrency) {
                case 'PHP': locale = 'en-PH'; symbol = 'PHP'; break;
                case 'USD': locale = 'en-US'; symbol = 'USD'; break;
                case 'EUR': locale = 'en-GB'; symbol = 'EUR'; break;
                case 'SGD': locale = 'en-SG'; symbol = 'SGD'; break;
                case 'AUD': locale = 'en-AU'; symbol = 'AUD'; break;
                case 'GBP': locale = 'en-GB'; symbol = 'GBP'; break;
                case 'JPY': locale = 'ja-JP'; symbol = 'JPY'; break;
                default: break;
            }

            // Use the native toLocaleString for professional currency formatting.
            return convertedAmount.toLocaleString(locale, { style: 'currency', currency: symbol, minimumFractionDigits: 2 });
        }
        
        // Function to rebuild the entire route details output, including the dynamic currency selector.
        function updateFareDisplay() {
            // Get the currently selected currency from the dropdown.
            const currencySelector = document.getElementById('currency-selector');
            const selectedCurrency = currencySelector ? currencySelector.value : BASE_CURRENCY;
            
            // Calculate and format the fare for the currently selected currency.
            const displayedFare = formatAndConvertCurrency(currentFareSGD, selectedCurrency);
            
            // Build the options list for the selector (needs to be rebuilt inside the results div).
            let optionsHtml = '';
            // Sort currencies alphabetically for better user experience.
            const sortedCurrencies = Object.keys(EXCHANGE_RATES).sort();

            sortedCurrencies.forEach(currency => {
                const isSelected = currency === selectedCurrency ? 'selected' : '';
                optionsHtml += `<option value="${currency}" ${isSelected}>${currency}</option>`; 
            });

            // Update the route details div with the new results and the dynamic currency selector.
            document.getElementById('route-details').innerHTML = `
                <p class="fw-bold text-success">Route Found!</p>
                <ul>
                    <li>Distance: ${currentDistanceText}</li>
                    <li>Estimated Driving Time: ${currentDurationText}</li>
                </ul>
                <div class="alert alert-info">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <p class="mb-0 fw-bold">Estimated Taxi Fare:</p> 
                        
                        <select class="form-select form-select-sm w-auto" id="currency-selector" onchange="updateFareDisplay()">
                            ${optionsHtml}
                        </select>
                    </div>
                    
                    <h4 id="fare-output">${displayedFare}</h4>
                    <small class="text-danger">* The rate is $${TAXI_RATE_PER_KM_SGD.toFixed(2)} SGD/km. This estimate does not include initial fees or surcharges.</small>
                </div>
            `;
            // NOTE: The onchange listener must be re-attached because the element was rebuilt.
        }

        /* --- GOOGLE MAPS & ROUTING SETUP --- */

        let map; // Global variable for the map object.
        // PHP-injected coordinates of the destination.
        let destinationLat = <?php echo $center_lat; ?>;
        let destinationLng = <?php echo $center_lng; ?>;
        let destinationName = "<?php echo htmlspecialchars($destination['Name']); ?>";

        // This function is the callback for the Google Maps API script loading.
        function initMap() {
            const destinationCoords = { lat: destinationLat, lng: destinationLng };

            // Initialize the map centered on the destination.
            map = new google.maps.Map(document.getElementById("map"), {
                zoom: 14,
                center: destinationCoords,
            });

            // Place a marker on the map for the destination.
            new google.maps.Marker({
                position: destinationCoords,
                map: map,
                title: destinationName,
            });

            // Set up the routing and input features.
            setupRouting();
        }

        // Sets up the Autocomplete and the button click listener for directions.
        function setupRouting() {
            const originInput = document.getElementById('origin-input');
            const routeDetails = document.getElementById('route-details');
            const calculateBtn = document.getElementById('calculate-route-btn');

            // Initialize Google Places Autocomplete on the origin input field.
            const autocomplete = new google.maps.places.Autocomplete(originInput);
            // Restrict the search results to Singapore only.
            autocomplete.setComponentRestrictions({'country': ['sg']}); 
            
            const destination = { lat: destinationLat, lng: destinationLng };

            // Listener for the "Get Route" button click.
            calculateBtn.addEventListener('click', () => {
                const origin = originInput.value;
                if (!origin) {
                    routeDetails.innerHTML = '<p class="text-danger">Please enter a starting location.</p>';
                    return;
                }

                const directionsService = new google.maps.DirectionsService();
                const directionsRenderer = new google.maps.DirectionsRenderer({ map: map });
                
                // Request the driving route from the origin to the destination.
                directionsService.route(
                    {
                        origin: origin,
                        destination: destination,
                        travelMode: google.maps.TravelMode.DRIVING, // Specifies driving mode
                    },
                    (response, status) => {
                        if (status === "OK") {
                            // Draw the route on the map.
                            directionsRenderer.setDirections(response);
                            
                            const route = response.routes[0].legs[0];
                            // Distance is in meters, divide by 1000 to get kilometers.
                            const distance_km = route.distance.value / 1000; 
                            
                            // Save the results to the global state variables.
                            currentDistanceText = route.distance.text;
                            currentDurationText = route.duration.text;
                            // Calculate the base fare (Distance in km * Rate per km).
                            currentFareSGD = distance_km * TAXI_RATE_PER_KM_SGD; 

                            // Call the function to display the results with the currency selector.
                            updateFareDisplay(); 
                        } else {
                            // If the route fails (e.g., location not found).
                            routeDetails.innerHTML = `<p class="text-danger">Could not find a route from that location. Status: ${status}</p>`;
                            directionsRenderer.setMap(null); // Clear any previous route.
                        }
                    }
                );
            });
        }
    </script>
</body>
</html>