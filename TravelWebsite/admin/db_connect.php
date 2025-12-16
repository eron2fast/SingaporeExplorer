<?php 
// This file establishes the connection to the MSSQL database

$serverName = "Eron2Fast\\SQLEXPRESS"; 
$connectionOptions = [ 
    "Database" => "TravelDB", 
    "TrustServerCertificate" => true,
    "Authentication" => "ActiveDirectoryIntegrated"
]; 

$conn = sqlsrv_connect($serverName, $connectionOptions); 
if ($conn === false) { 
    // Log error for debugging, but prevent showing internal details to users
    error_log("Database Connection Failed: " . print_r(sqlsrv_errors(), true));
    die("Database connection failed. Please check the server settings.");
} 
?>