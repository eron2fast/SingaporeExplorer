
<?php 
include 'db_connect.php'; 

// Fetch all destinations and their custom pricing
$sql = "SELECT d.Name, d.Description, d.ImageUrl, c.BasePricePHP
        FROM Destinations d
        JOIN CustomPricing c ON d.Name = c.DestinationName
        ORDER BY d.Name";
$result = sqlsrv_query($conn, $sql);

$destinations_found = ($result && sqlsrv_has_rows($result));
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Design Your Custom Tour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
</head>

<body>
    <?php include 'header.php'; ?> 
    
    <main class="container my-5" style="padding-top: 50px;">
        <h1 class="text-center heading-custom mb-3">Build Your Custom Tour Package</h1>
        <p class="text-center lead mb-4">Select the destinations you want to visit below to calculate the estimated base price.</p>
        
        <div class="row">
            <div class="col-lg-9">
                <h3 class="heading-custom mb-4">Available Destinations (Click to Add)</h3>
                <div class="row" id="destination-list">
                    <?php if ($destinations_found): ?>
                        <?php while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card card-custom h-100 shadow-sm destination-card" 
                                     data-name="<?php echo htmlspecialchars($row['Name']); ?>"
                                     data-price="<?php echo htmlspecialchars($row['BasePricePHP']); ?>">
                                    <img src="images/<?php echo htmlspecialchars($row['ImageUrl']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['Name']); ?>">
                                    <div class="card-body">
                                        <h5 class="card-title text-secondary-blue"><?php echo htmlspecialchars($row['Name']); ?></h5>
                                        <p class="card-text mb-2">
                                            Base Price: <span class="fw-bold text-primary-red">
                                                <span class="price-convert" data-price-php="<?php echo htmlspecialchars($row['BasePricePHP']); ?>">
                                                    ₱<?php echo number_format($row['BasePricePHP'], 2); ?>
                                                </span>
                                            </span>
                                        </p>
                                        <button type="button" class="btn btn-sm btn-outline-custom add-btn w-100" data-added="false">
                                            Add to Tour
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center">No destinations available for custom pricing. Please check your **CustomPricing** table.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="card card-custom sticky-top" style="top: 80px;">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Tour Summary</h5>
                    </div>
                    <div class="card-body">
                        
                        <div class="mb-3">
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
                        <p class="fw-bold">Selected Spots:</p>
                        <ul id="selected-list" class="list-unstyled mb-3">
                            <li class="text-muted" id="empty-message">No places added yet.</li>
                        </ul>
                        <hr>
                        <h4 class="heading-custom">Estimated Base Price:</h4>
                        
                        <h2 class="text-primary-red mb-4">
                             <span id="total-price" class="price-convert" data-price-php="0.00">₱0.00</span>
                        </h2>
                        
                        <a href="#" id="inquire-link" class="btn btn-custom w-100 mb-2 disabled">
                            Proceed to Final Inquiry
                        </a>
                        
                        <a href="packages.php" class="btn btn-sm btn-outline-secondary w-100 mt-2">
                            Back to Packages
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script> 
</body>
</html>