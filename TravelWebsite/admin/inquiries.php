<?php 
// 1. SECURITY CHECK: Ensures only logged-in users with RoleID 1 (Admin) can access this page
include 'auth_check.php';
include '../db_connect.php'; // Include database connection from the root directory
include '../brevo_api_send.php'; // Include the Brevo API sender function

$message = '';
$inquiry_error = '';

// --- Handle any incoming messages from actions ---
if (isset($_GET['msg'])) {
    $message = '<div class="alert alert-info">' . htmlspecialchars($_GET['msg']) . '</div>';
}

// --- 2. Handle DELETE or CANCEL actions ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    // Sanitize the input ID as an integer
    $inquiryId = (int)$_GET['id'];
    $action = $_GET['action'];
    
    $msg = ''; // Initialize local message variable for the action

    if ($action === 'delete') {
        // SECURE DELETE: Permanently remove the record
        $sql = "DELETE FROM Inquiries WHERE InquiryID = ?";
        $params = array($inquiryId);
        $stmt = sqlsrv_query($conn, $sql, $params);
        
        if ($stmt) {
            $msg = 'Booking record permanently deleted.';
        } else {
            $msg = 'Error deleting booking record.';
            error_log("Admin Delete Error: " . print_r(sqlsrv_errors(), true));
        }
    } elseif ($action === 'cancel') {
        
        // 1. Fetch necessary details (Email, FullName, PackageName) BEFORE status update
        $sqlFetch = "SELECT Email, FullName, PackageName 
                     FROM Inquiries
                     WHERE InquiryID = ?"; 
        $stmtFetch = sqlsrv_query($conn, $sqlFetch, array($inquiryId));

        $inquiryRow = false; 

        if ($stmtFetch === false) {
            error_log("SQL Fetch Error during Cancellation: " . print_r(sqlsrv_errors(), true));
        } else {
            $inquiryRow = sqlsrv_fetch_array($stmtFetch, SQLSRV_FETCH_ASSOC);
        }

        // 2. SECURE CANCEL: Update the Status column
        $sqlCancel = "UPDATE Inquiries SET Status = 'Cancelled' WHERE InquiryID = ?";
        $paramsCancel = array($inquiryId);
        $stmtCancel = sqlsrv_query($conn, $sqlCancel, $paramsCancel);
        
        if ($stmtCancel) {
            $msg = 'Booking successfully marked as Cancelled.';
            
            // 3. SCENARIO 3: Send Cancellation Email via Brevo
            if ($inquiryRow) {
                $recipient = $inquiryRow['Email'];
                $fullName = $inquiryRow['FullName'];
                $packageName = $inquiryRow['PackageName'] ?? 'Custom Package'; 

                $subject = "Cancellation Notice: Booking #{$inquiryId}";
                $body = "Dear {$fullName},\n\nWe regret to inform you that your booking request (#{$inquiryId}) for the '{$packageName}' package has been officially CANCELLED by the administrator.\n\nIf this was done in error or if you have any questions, please contact us immediately.\n\nThank you,\nSingapore Explorer Team";

                // Call the configured Brevo sending function
                if (!send_email($recipient, $subject, $body)) {
                    $msg .= " WARNING: Failed to send cancellation email notification via Brevo.";
                }
            } else {
                $msg .= " Warning: Could not find user details to send email.";
            }
        } else {
            $msg = 'Error updating booking status.';
            error_log("Admin Cancel Error: " . print_r(sqlsrv_errors(), true));
        }
    }
    
    // Redirect to clear GET parameters and display the message
    header("Location: inquiries.php?msg=" . urlencode($msg));
    exit;
}

// --- 3. Fetch all inquiries for display ---
$sql = "SELECT InquiryID, FullName, Email, PackageName, PreferredDate, TotalCalculatedPrice, Travelers, Status, Message, TravelerNamesList, PaymentOption FROM Inquiries";
$inquiries_result = sqlsrv_query($conn, $sql);

// Check for fetching error
if ($inquiries_result === false) {
    error_log("Inquiry Fetch Error: " . print_r(sqlsrv_errors(), true));
    $inquiries_result = []; 
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Manage Inquiries</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* CSS for status badges */
        .status-badge { padding: 4px 8px; border-radius: 5px; font-weight: bold; }
        .status-badge.New { background-color: #0d6efd; color: white; }
        .status-badge.Cancelled { background-color: #dc3545; color: white; }
        .status-badge.Confirmed { background-color: #198754; color: white; }

        /* Background and Wrapper Styles */
        body { 
            background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('../images/hero-singapore2.jpg');
            background-size: cover; 
            background-position: center top; 
            background-attachment: fixed;
            min-height: 100vh;
            padding-top: 50px; /* Space from top */
        }

        /* Container styling for opaque background */
        .admin-content-wrapper {
            background-color: rgba(255, 255, 255, 0.62); /* Semi-transparent white */
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            margin-bottom: 50px;
        }
    </style>
</head>
<body>
    <div class="container-fluid my-5 admin-content-wrapper">
        <h1 class="mb-3"><i class="fas fa-user-shield"></i> Admin Dashboard</h1>
        <p class="lead">Managing Booking Inquiries for Singapore Explorer</p>
        <hr>
        
        <div class="d-flex justify-content-between mb-4">
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Admin User'); ?>.</p>
            <div>
                <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <a href="../logout.php" class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php echo $message; ?>

        <div class="table-responsive">
            <table class="table table-hover table-striped caption-top">
                <caption>Total Inquiries: <?php echo (is_array($inquiries_result) ? count($inquiries_result) : (sqlsrv_has_rows($inquiries_result) ? sqlsrv_num_rows($inquiries_result) : 0)); ?></caption>
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Customer / Travelers</th>
                        <th>Package</th>
                        <th>Date</th>
                        <th>Total Price (PHP)</th>
                        <th>Status</th>
                        <th>Details</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (!is_array($inquiries_result) && $inquiries_result !== false): 
                        while ($row = sqlsrv_fetch_array($inquiries_result, SQLSRV_FETCH_ASSOC)): 
                            // NULL Check Fix: Safely check if PreferredDate is a DateTime object before formatting
                            $displayDate = ($row['PreferredDate'] instanceof DateTime) ? $row['PreferredDate']->format('Y-m-d') : 'N/A';
                    ?>
                    <tr>
                        <td><?php echo $row['InquiryID']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($row['FullName']); ?>
                            <br><small class="text-muted">(<?php echo $row['Travelers']; ?> people)</small>
                        </td>
                        <td><?php echo htmlspecialchars($row['PackageName']); ?></td>
                        <td><?php echo $displayDate; ?></td> 
                        <td>**₱<?php echo number_format($row['TotalCalculatedPrice'], 2); ?>**</td>
                        <td><span class="status-badge <?php echo htmlspecialchars($row['Status']); ?>"><?php echo htmlspecialchars($row['Status']); ?></span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $row['InquiryID']; ?>">
                                View Msg
                            </button>
                        </td>
                        <td>
                            <?php if ($row['Status'] != 'Cancelled'): ?>
                                <a href="inquiries.php?action=cancel&id=<?php echo $row['InquiryID']; ?>" 
                                   class="btn btn-sm btn-warning" 
                                   onclick="return confirm('WARNING: Mark booking #<?php echo $row['InquiryID']; ?> as CANCELLED?');">Cancel</a>
                            <?php endif; ?>
                            
                            <a href="inquiries.php?action=delete&id=<?php echo $row['InquiryID']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Are you sure you want to PERMANENTLY DELETE record #<?php echo $row['InquiryID']; ?>?');">Delete</a>
                        </td>
                    </tr>
                    
                    <div class="modal fade" id="detailsModal<?php echo $row['InquiryID']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Details for Inquiry #<?php echo $row['InquiryID']; ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p><strong>Message:</strong></p>
                                    <p class="p-2 border rounded bg-light"><?php echo nl2br(htmlspecialchars($row['Message'])); ?></p>
                                    <p><strong>Customer Name:</strong> <?php echo htmlspecialchars($row['FullName']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($row['Email']); ?></p> 
                                    <p><strong>Payment Option:</strong> <?php echo htmlspecialchars($row['PaymentOption']); ?></p>
                                    <p><strong>Travelers List:</strong> <?php echo htmlspecialchars($row['TravelerNamesList']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center">No inquiries found in the database.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>