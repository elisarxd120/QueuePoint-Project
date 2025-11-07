<?php
/**
 * api/complete_request.php - Handles the completion of a student request.
 *
 * This script is responsible for updating the status of a specific student request to 'completed'
 * in the database. It specifically targets requests that are currently in the 'processing' state.
 * It expects a POST request with a JSON payload containing the `requestId`. Upon successful update,
 * it returns a JSON response indicating success; otherwise, it returns an error message if the
 * request ID is invalid, the request is not in the 'processing' state, or a database error occurs.
 *
 * The script begins by including the database configuration. It then decodes the JSON request body
 * to get the `requestId` and validates it to ensure it's a positive integer. A prepared statement
 * updates the `status` of the request to 'completed', with an additional condition to ensure the
 * original status was 'processing'. The `rowCount()` method verifies if the update was successful.
 * JSON responses and appropriate HTTP status codes are returned to the client, along with robust
 * error handling for PDO exceptions.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$requestId = isset($data['requestId']) ? intval($data['requestId']) : 0;

if ($requestId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request ID']);
    exit;
}

try {
    // Update the request status to 'completed'
    $stmt = $pdo->prepare("UPDATE requests SET status = 'completed' WHERE id = ? AND status = 'processing'");
    $result = $stmt->execute([$requestId]);
    
    if ($result && $stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Request has been marked as completed'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Request not found or not in processing state'
        ]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>