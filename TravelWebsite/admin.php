<?php 
// This file is the Administration panel for managing customer inquiries.
// It performs Read, Update, and Delete operations on the Inquiries database table.

// Start the session to check if the user is logged in as an administrator.
session_start();

// Connect to the SQL server database.
include 'db_connect.php'; 

// Variable to store success or error messages to display to the admin.
$message = '';

// --- 1. DELETE OPERATION (D in CRUD) ---
// Check if a 'delete_id' was passed in the URL (GET request).
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id']; // Safely convert the ID to an integer.
    
    // SQL query to delete the inquiry with the specific ID.
    $sql = "DELETE FROM Inquiries WHERE InquiryID = ?";
    
    // Execute the delete query using the Inquiry ID.
    $stmt = sqlsrv_query($conn, $sql, array($delete_id));

    if ($stmt) {
        // Success message displayed in a red alert (common convention for delete actions).
        $message = '<div class="alert alert-danger text-center" role="alert">Inquiry #' . $delete_id . ' deleted successfully!</div>';
    } else {
        // Error message if the deletion failed.
        $message = '<div class="alert alert-warning text-center" role="alert">Error deleting inquiry.</div>';
    }
}

// --- 2. UPDATE OPERATION (U in CRUD) ---
// Check if the status update form was submitted (POST request).
if (isset($_POST['update_status'])) {
    $inquiry_id = (int)$_POST['inquiry_id']; // Get the ID of the record to update.
    $new_status = $_POST['new_status']; // Get the new status value.
    
    // Validate status input for security. Only allows specific, known status values.
    $allowed_statuses = ['New', 'Processing', 'Closed'];
    if (in_array($new_status, $allowed_statuses)) {
        // SQL query to update only the Status column for the given InquiryID.
        $sql = "UPDATE Inquiries SET Status = ? WHERE InquiryID = ?";
        $params = array($new_status, $inquiry_id); // Parameters for the prepared statement.
        $stmt = sqlsrv_query($conn, $sql, $params);

        if ($stmt) {
            // Success message confirming the status change.
            $message = '<div class="alert alert-success text-center" role="alert">Inquiry #' . $inquiry_id . ' status updated to ' . $new_status . '!</div>';
        } else {
            $message = '<div class="alert alert-warning text-center" role="alert">Error updating status.</div>';
        }
    }
}

// --- 3. READ OPERATION (R in CRUD) ---
// SQL query to fetch all inquiries from the database.
$sql_read = "SELECT InquiryID, FullName, Email, Travelers, PreferredDate, Message, Status, InquiryDate FROM Inquiries ORDER BY InquiryDate DESC";
$stmt_read = sqlsrv_query($conn, $sql_read);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> 
</head>

<body>
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">🔑 Admin Dashboard</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">View Public Site</a>
                <a class="nav-link" href="logout.php">Logout</a>             </div>
        </div>
    </nav>
            <main class="container-fluid py-5">
        <h2 class="text-center heading-custom mb-5">Inquiry Management (CRUD)</h2>
        
                <?php echo $message; ?>

                <div class="table-responsive">
            <table class="table table-hover table-striped table-inquiries align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Travelers</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Check if the database query was successful.
                    if ($stmt_read) {
                        // Loop through every inquiry record fetched from the database.
                        while ($row = sqlsrv_fetch_array($stmt_read, SQLSRV_FETCH_ASSOC)) {
                            // Format the InquiryDate object into a readable string (Year-Month-Day Hour:Minute).
                            $inquiry_date = $row['InquiryDate'] ? $row['InquiryDate']->format('Y-m-d H:i') : 'N/A';
                            
                            // Determine the bootstrap color class for the Status badge.
                            $status_class = match ($row['Status']) {
                                'New' => 'bg-danger text-white', // Red for new, unhandled inquiries.
                                'Processing' => 'bg-warning text-dark', // Yellow for ongoing inquiries.
                                'Closed' => 'bg-success text-white', // Green for completed inquiries.
                                default => 'bg-secondary text-white',
                            };

                            echo '<tr>';
                            // Display basic inquiry data.
                            echo '<td>' . htmlspecialchars($row['InquiryID']) . '</td>';
                            echo '<td>' . $inquiry_date . '</td>';
                            echo '<td>' . htmlspecialchars($row['FullName']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['Email']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['Travelers']) . '</td>';
                            // Truncate the message text to fit in the table cell.
                            echo '<td>' . htmlspecialchars(substr($row['Message'], 0, 50)) . '...</td>';
                            // Display the Status badge.
                            echo '<td><span class="badge ' . $status_class . '">' . htmlspecialchars($row['Status']) . '</span></td>';
                            echo '<td>';
                            
                            // Status Update Form (UPDATE)
                            // This form submits back to this page via POST to trigger the update logic.
                            echo '<form method="POST" class="d-inline-block me-2">';
                            echo '<input type="hidden" name="inquiry_id" value="' . $row['InquiryID'] . '">';
                            // Dropdown menu for selecting the new status.
                            echo '<select name="new_status" class="form-select form-select-sm d-inline-block w-auto">';
                            echo '<option value="New" ' . ($row['Status'] == 'New' ? 'selected' : '') . '>New</option>';
                            echo '<option value="Processing" ' . ($row['Status'] == 'Processing' ? 'selected' : '') . '>Processing</option>';
                            echo '<option value="Closed" ' . ($row['Status'] == 'Closed' ? 'selected' : '') . '>Closed</option>';
                            echo '</select>';
                            echo '<button type="submit" name="update_status" class="btn btn-sm btn-primary ms-1">Update</button>';
                            echo '</form>';
                            
                            // Delete Link (DELETE)
                            // This link sends a GET request back to this page with the 'delete_id'.
                            echo '<a href="admin.php?delete_id=' . $row['InquiryID'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Are you sure you want to delete this inquiry?\')">Delete</a>';
                            
                            echo '</td>';
                            echo '</tr>';
                        }
                    } else {
                        // Message displayed if no inquiries are found in the database.
                        echo '<tr><td colspan="8" class="text-center">No inquiries found.</td></tr>';
                        // Log the error if the read query failed.
                        error_log("Read Error: " . print_r(sqlsrv_errors(), true));
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </main>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>