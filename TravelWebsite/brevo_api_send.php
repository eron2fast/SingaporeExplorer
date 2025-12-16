<?php

const BREVO_API_KEY = 'YOUR_BREVO_API_KEY_HERE';
// The verified sender email address.
const SENDER_EMAIL = "r0nspenus@gmail.com"; 
const SENDER_NAME = "Singapore Explorer"; 

/**
 
 * @param string 
 * @param string 
 * @param string 
 * @return bool 
 */
function send_email($recipient_email, $subject, $body_text) {
    
    $url = "https://api.brevo.com/v3/smtp/email";
    
    $data = array(
        "sender" => array(
            "name" => SENDER_NAME,
            "email" => SENDER_EMAIL
        ),
        "to" => array(
            array("email" => $recipient_email)
        ),
        "subject" => $subject,
        "textContent" => $body_text
    );
    
    $headers = array(
        'accept: application/json',
        'api-key: ' . BREVO_API_KEY,
        'content-type: application/json'
    );

    // Initialize cURL session 
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Brevo API returns 201 on successful creation of the email job
    if ($http_code == 201) {
        return true; 
    } else {
        // Log the error response for debugging
        error_log("Brevo API Error (HTTP {$http_code}): " . $response);
        return false;
    }
}
?>