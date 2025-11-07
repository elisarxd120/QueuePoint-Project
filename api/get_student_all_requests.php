<?php
/**
 * api/get_student_all_requests.php - Retrieves all requests and user details for a given student number.
 *
 * This script is designed to provide a comprehensive overview of a student's profile and their
 * entire history of requests. It is typically used in a student portal or an administrative interface
 * where all interactions related to a specific student need to be displayed. The script expects a GET
 * request with the `student_number` as a query parameter and returns a JSON object containing the
 * student's personal information and a list of all their submitted requests.
 *
 * The script sets the content type to JSON and includes the database configuration. It validates the
 * presence and non-emptiness of the `student_number` GET parameter. A PDO connection is obtained,
 * and two prepared statements are executed: one to fetch the user's details from the `users` table
 * using their student number, and another to retrieve all requests associated with that user's ID from
 * the `requests` table, ordered by creation date. The fetched user and request data are then combined
 * into a JSON response with a `success` flag. Robust error handling is implemented for cases where the
 * student is not found or a database error occurs, returning appropriate messages.
 */
header('Content-Type: application/json');
require_once '../config/database.php';

$response = ['success' => false, 'message' => ''];

if (isset($_GET['student_number']) && !empty($_GET['student_number'])) {
    $student_number = $_GET['student_number'];

    try {
        $pdo = get_db_connection();

        // Fetch user details
        $stmt_user = $pdo->prepare("SELECT id, full_name, student_number, course, section, year_attended FROM users WHERE student_number = ?");
        $stmt_user->execute([$student_number]);
        $user = $stmt_user->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Fetch all requests for this user
            $stmt_requests = $pdo->prepare("SELECT id, document_type, queue_number, counter_number, status, created_at FROM requests WHERE user_id = ? ORDER BY created_at DESC");
            $stmt_requests->execute([$user['id']]);
            $requests = $stmt_requests->fetchAll(PDO::FETCH_ASSOC);

            $response['success'] = true;
            $response['user'] = $user;
            $response['requests'] = $requests;
        } else {
            $response['message'] = 'Student not found.';
        }

    } catch (PDOException $e) {
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Student number is required.';
}

echo json_encode($response);
?> 