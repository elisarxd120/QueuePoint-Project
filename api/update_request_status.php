<?php
/**
 * api/update_request_status.php - Updates the status of a specific student request.
 *
 * This script provides a generic endpoint for modifying the status of a student request
 * in the database. It is utilized by the administrative interface to change a request's
 * state (e.g., from 'pending' to 'processing', 'processing' to 'completed', etc.).
 * The script expects a POST request with a JSON payload containing the `requestId` and the `status`.
 * It returns a JSON response indicating the success or failure of the update operation.
 *
 * The script begins by including the database configuration and setting the content type to JSON.
 * It decodes the incoming JSON request body and validates that both `requestId` and `status`
 * parameters are present. It further validates the `status` against a predefined list of allowed
 * values to prevent invalid data entry. A prepared SQL statement is then executed to update the
 * `status` column for the specified request ID. The `rowCount()` method is used to determine if
 * the update was successful. Appropriate JSON responses are returned to the client, along with
 * robust error handling for missing parameters, invalid status values, and database exceptions.
 */
require_once(__DIR__ . '/../config/database.php');
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['requestId']) || !isset($data['status'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}
$requestId = intval($data['requestId']);
$status = $data['status'];
$allowed = ['pending', 'processing', 'completed', 'cancelled'];
if (!in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}
try {
    $stmt = $pdo->prepare('UPDATE requests SET status = ? WHERE id = ?');
    $stmt->execute([$status, $requestId]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Request not found or status unchanged']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} 