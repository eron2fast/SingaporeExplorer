<?php
// ========================================
// PHP LOGIC SECTION: This code runs on the server before the form page loads (GET) and after the form is submitted (POST).
// ========================================

// REQUIRED FILES: We need these two files to make the page work.

// Connects to the SQL Server database (TravelDB) so we can fetch prices and save the booking.
include 'db_connect.php';

// This file has the function for sending emails using the Brevo API.
include 'brevo_api_send.php';


// ========================================
// STARTING VARIABLES (Defaults)
// ========================================

// This variable will hold any success or error message (the alert box) shown to the user.
$message = '';

// This variable stores the default text that shows up in the Message box on the form.
$prefilled_message = '';

// The default number of people is 1.
$prefilled_travelers = 1;

// If the user just clicks "Inquire" without selecting a package, this is the default name.
$prefilled_package = 'Standard Inquiry'; 

// The price per person starts at 0.00.
$prefilled_base_price = 0.00; 


// ========================================
// 1. HANDLE URL PARAMETERS (PRE-FILLING LOGIC - GET)
// ========================================

// Check if a package name was sent to this page through the URL (this happens when linking from packages.php or custom_builder.php).
if (isset($_GET['package'])) {
    // Store the selected package name safely.
    $prefilled_package = htmlspecialchars($_GET['package']);

    // CASE A: Custom Builder Link (We check for the 'message' parameter, which only the custom builder sends)
    if (isset($_GET['message'])) {
        // Get the custom message and package name from the URL.
        $userMessage = htmlspecialchars($_GET['message']);
        
        // Combine the package name and custom message so the user can see what they chose.
        $prefilled_message = "Regarding Custom Package: {$prefilled_package}\n\n{$userMessage}";
        
        // Capture BasePrice sent from Custom Builder. This is the calculated price from the previous step.
        if (isset($_GET['basePrice']) && is_numeric($_GET['basePrice'])) {
            $prefilled_base_price = (float)$_GET['basePrice'];
        }

        // Capture traveler count sent from Custom Builder.
        if (isset($_GET['travelers']) && is_numeric($_GET['travelers'])) {
            $prefilled_travelers = (int)$_GET['travelers'];
        }
    } 
    // CASE B: Standard Package Link (We check for the 'days' parameter, which standard packages send)
    elseif (isset($_GET['days'])) {
        $durationDays = htmlspecialchars($_GET['days']);
        
        // CRITICAL: Since the price wasn't in the URL, we must look up the correct price from the database.
        $sqlPrice = "SELECT PricePHP FROM TourPackages WHERE Title = ?";
        
        // Use prepared statements (array of variables) for security. This prevents SQL injection.
        $params = array($prefilled_package);
        $stmtPrice = sqlsrv_query($conn, $sqlPrice, $params);
        
        // If the package is found in the database, grab its price.
        if ($stmtPrice && $priceRow = sqlsrv_fetch_array($stmtPrice, SQLSRV_FETCH_ASSOC)) {
            $prefilled_base_price = (float)$priceRow['PricePHP'];
        } else {
            // Fallback price if the package is not found in the DB.
            $prefilled_base_price = 0.00;
        }
        
        // Set a simple default message for standard packages.
        $prefilled_message = "I am interested in the standard package: {$prefilled_package} (${durationDays} days).";
        
        // Default to 1 traveler for a standard package link.
        $prefilled_travelers = 1; 
    }
}


// ========================================
// 2. HANDLE FORM SUBMISSION (POST REQUEST)
// ========================================

// Check if the form was submitted using the POST method.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and clean up all the customer input from the form fields.
    $mainFullName = $_POST['mainFullName'];
    $email = $_POST['email'];
    $preferredDate = $_POST['preferredDate'];
    $userMessage = $_POST['message'];
    $paymentOption = $_POST['paymentOption'];
    
    // CRITICAL: Safely collect structured data from the hidden fields (these came from the pre-filling logic).
    $packageName = $_POST['packageName'] ?? 'Standard Inquiry'; 
    $basePrice = isset($_POST['basePrice']) ? (float)$_POST['basePrice'] : 0.00; 
    
    // Collect the array of traveler names created by the JavaScript.
    $travelerNames = isset($_POST['travelerName']) ? $_POST['travelerName'] : [];
    
    // Count the total number of travelers.
    $totalTravelers = count($travelerNames);
    
    // Combine all traveler names into one string to save in the 'TravelerNamesList' column of the Inquiries table.
    $allTravelerNames = implode(", ", $travelerNames);

    // Perform the final total price calculation on the server to prevent fraud.
    $totalCalculatedPrice = $basePrice * $totalTravelers;

    // 3. SQL statement to INSERT data (NOTE: The current method uses string concatenation which is generally UNSAFE against SQL injection.)
    $sql = "INSERT INTO Inquiries (FullName, Email, Travelers, PreferredDate, PackageName, BasePrice, TotalCalculatedPrice, PaymentOption, TravelerNamesList, Message, Status) 
        VALUES (
                '$mainFullName', 
                '$email', 
                '$totalTravelers', 
                '$preferredDate', 
                '$packageName',
                '$basePrice',
                '$totalCalculatedPrice',
                '$paymentOption',
                '$allTravelerNames', 
                '$userMessage', 
                'New'
            )";
    
    // Execute the SQL query to insert the booking record.
    $result = sqlsrv_query($conn, $sql);

    // 4. ERROR OR SUCCESS HANDLING
    if ($result === false) {
        // If the query failed, show a red error message to the customer.
        $message = '<div class="alert alert-danger text-center" role="alert">Error submitting booking. Please try again.</div>';
        // Log the detailed error on the server for later debugging.
        error_log("Booking Error: " . print_r(sqlsrv_errors(), true));
    } else {
        // If the query succeeded, show a green success message with the final price.
        $message = '<div class="alert alert-success text-center" role="alert">Success! Your booking request for ₱' . number_format($totalCalculatedPrice, 2) . ' has been submitted!</div>';
        
        // NOTE: Email sending logic from the previous script is commented out in this version, but this is where it would go.
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Your Tour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
    
    <style>
        /* CSS for the body background image and fixed scrolling effect. */
        body { 
            background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('images/mbs1.jpg');
            background-size: cover; 
            background-position: center center; 
            background-attachment: fixed;
            min-height: 100vh;
        }
        
        /* Wrapper for all content to push it down past the fixed navbar. */
        .main-content-wrapper {
            padding-top: 80px; 
            width: 100%;
            display: flex;
            justify-content: center; /* Center the form container horizontally */
        }

        /* Container for the form itself, giving it a max width and semi-transparent background. */
        .container-sm { 
            max-width: 650px;
            padding: 30px;
            background-color: rgba(255, 255, 255, 0.95); 
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); 
            margin-top: 20px; 
            margin-bottom: 50px;
        }
    </style>
</head>

<body>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">✈️ Singapore Explorer</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="destinations.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="packages.php">Tour Packages</a></li> 
                    <li class="nav-item"><a class="nav-link active" href="inquire.php">Inquire</a></li>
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
    
    <div class="main-content-wrapper">
        <div class="container-sm"> 
            
            <div class="row mb-4 justify-content-center">
                <div class="col-12">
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
            
            <h2 class="text-center heading-custom">Custom Trip Inquiry</h2>
            <p class="text-center mb-4">Finalize your booking request and tell us about your group.</p>

            <?php echo $message; ?>

            <form action="inquire.php" method="POST" onsubmit="return validateForm()">
                <input type="hidden" name="packageName" id="hiddenPackageName" value="<?php echo htmlspecialchars($prefilled_package); ?>">
                <input type="hidden" name="basePrice" id="hiddenBasePrice" value="<?php echo htmlspecialchars($prefilled_base_price); ?>"> 
                <input type="hidden" name="travelers" id="hidden-traveler-count" value="<?php echo $prefilled_travelers; ?>">

                <fieldset class="mb-4 p-3 border rounded bg-light">
                    <legend class="float-none w-auto px-2 heading-custom fs-5">Package & Price Summary</legend>
                    
                    <div class="mb-3">
                        <label for="packageDisplay" class="form-label">Chosen Package</label>
                        <input type="text" class="form-control" id="packageDisplay" value="<?php echo htmlspecialchars($prefilled_package); ?>" disabled>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="basePriceDisplay" class="form-label">Base Price (Per Person)</label>
                            <input type="text" class="form-control" id="basePriceDisplay" value="₱<?php echo number_format($prefilled_base_price, 2); ?>" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="totalPriceDisplay" class="form-label">Estimated Total Price</label>
                            <input type="text" class="form-control fw-bold text-primary-red" id="totalPriceDisplay" value="Calculating..." disabled>
                        </div>
                    </div>
                </fieldset>
                
                <fieldset class="mb-4 p-3 border rounded">
                    <legend class="float-none w-auto px-2 heading-custom fs-5">Contact Details</legend>
                    
                    <div class="mb-3">
                        <label for="mainFullName" class="form-label">Main Contact Name</label>
                        <input type="text" class="form-control" id="mainFullName" name="mainFullName" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="preferredDate" class="form-label">Preferred Travel Date</label>
                        <input type="date" class="form-control" id="preferredDate" name="preferredDate" required>
                    </div>
                </fieldset>

                <fieldset class="mb-4 p-3 border rounded">
                    <legend class="float-none w-auto px-2 heading-custom fs-5">Travelers (<span id="traveler-count">1</span> Person Total)</legend>
                    
                    <div id="traveler-list-container">
                        <div class="input-group mb-2 traveler-input" id="traveler-0">
                            <span class="input-group-text">#1 (Main)</span>
                            <input type="text" class="form-control" id="traveler-name-0" value="Main Contact" disabled>
                            <input type="hidden" name="travelerName[]" id="traveler-hidden-0" value="">
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-custom mt-2" id="add-traveler-btn">
                            + Add Another Traveler
                        </button>
                        <input type="hidden" name="travelers" id="hidden-traveler-count" value="1"> 
                    </div>
                </fieldset>

                <fieldset class="mb-4 p-3 border rounded">
                    <legend class="float-none w-auto px-2 heading-custom fs-5">Payment & Details</legend>
                    
                    <div class="mb-3">
                        <label for="paymentOption" class="form-label">Preferred Payment Method</label>
                        <select class="form-select" id="paymentOption" name="paymentOption" required>
                            <option value="">Select an Option</option>
                            <option value="Bank Transfer">Bank Transfer (BDO/BPI)</option>
                            <option value="Credit Card">Credit Card (Online Payment)</option>
                            <option value="E-Wallet">E-Wallet (GCash/PayMaya)</option>
                            <option value="On-site Cash Deposit">On-site Cash Deposit</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="message" class="form-label">Package Details / Customization Request</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required><?php echo htmlspecialchars($prefilled_message); ?></textarea>
                    </div>
                </fieldset>

                <button type="submit" class="btn btn-custom w-100 mb-3 p-2">Submit Booking Request</button>
            </form>
        </div>
    </div>
    
    <footer class="bg-dark text-white text-center py-3 mt-5 w-100">
        <div class="container">
            <p class="mb-0">© 2025 Singapore Explorer | Project for Web Development | Aaron S. Penus | 09982990224 | pas0321@dlsud.edu.ph</p>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
</body>
</html>