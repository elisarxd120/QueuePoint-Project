<?php
/**
 * api/get_request_details.php - Retrieves detailed information for a specific student request.
 *
 * This script is designed to fetch all relevant details for a single student request based on its ID.
 * It is typically used when an administrator or staff member needs to view comprehensive information
 * about a particular queue entry, such as the student's name, document type, and current status.
 * The script expects a GET request with the `id` of the request as a query parameter.
 * It returns a JSON object containing the request details or an error message if the ID is missing
 * or the request is not found.
 *
 * The script starts by including the database configuration and setting the content type to JSON.
 * It validates the presence and integrity of the `id` query parameter. A prepared SQL statement
 * joins the `requests` and `users` tables to retrieve a comprehensive set of data, including
 * request-specific fields (queue number, document type, status, etc.) and associated user details
 * (student name, number, course, etc.). The fetched data is then encoded as a JSON object under
 * the 'request' key. Error handling is implemented for missing IDs, unfound requests, and database
 * connection issues, returning appropriate HTTP status codes and error messages.
 */
require_once(__DIR__ . '/../config/database.php');
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Missing request ID']);
    exit();
}
$requestId = intval($_GET['id']);
try {
    $sql = "SELECT r.id, r.queue_number, r.document_type, r.purpose, r.counter_number, r.status, r.created_at, u.full_name as student_name, u.student_number, u.course, u.section, u.year_attended FROM requests r JOIN users u ON r.user_id = u.id WHERE r.id = ?";
    $stmt = get_db_connection()->prepare($sql);
    $stmt->execute([$requestId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($request) {
        echo json_encode(['request' => $request]);
    } else {
        echo json_encode(['error' => 'Request not found']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?> 