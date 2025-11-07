<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$api_url = 'http://localhost/COSC%2070%20Web%20App/api/get_request_details.php?id=16';

echo "Attempting to fetch from API: {$api_url}\n\n";

$response = @file_get_contents($api_url);

if ($response === FALSE) {
    $error = error_get_last();
    echo "Error fetching API: " . ($error ? $error['message'] : 'Unknown error') . "\n";
} else {
    echo "API Raw Response:\n";
    echo htmlspecialchars($response); // Use htmlspecialchars to properly display HTML/PHP errors
}

?> 