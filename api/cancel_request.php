<?php
/**
 * api/cancel_request.php - Handles the cancellation of a student request.
 *
 * This script is responsible for updating the status of a specific student request to 'cancelled'
 * in the database. It expects a POST request with a JSON payload containing the `requestId`.
 * Upon successful update, it returns a JSON response indicating success; otherwise, it returns
 * an error message if the request ID is invalid or a database error occurs.
 *
 * The script first includes the database configuration to establish a PDO connection. It then
 * decodes the incoming JSON request body to extract the `requestId`. Basic validation ensures
 * the `requestId` is a positive integer. A prepared statement is used to update the `status`
 * column of the `requests` table for the specified `id`. The `rowCount()` method is used to
 * confirm if a record was actually updated. Appropriate HTTP status codes and JSON responses
 * are sent back to the client based on the operation's outcome, including handling PDO exceptions.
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
    // Update the request status to 'cancelled'
    $stmt = $pdo->prepare("UPDATE requests SET status = 'cancelled' WHERE id = ?");
    $result = $stmt->execute([$requestId]);
    
    if ($result && $stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Request has been cancelled'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Request not found or already cancelled'
        ]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>