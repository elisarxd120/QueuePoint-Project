<?php
/**
 * api/get_requests.php - Retrieves a list of pending requests for each counter.
 *
 * This script is designed to fetch the next several pending requests for both Counter 1 and Counter 2.
 * It is primarily used by the queue display system on the landing page to show students which requests
 * are next in line for processing at each counter. The script performs a database query to retrieve
 * a limited number of pending requests, ordered by their creation time to maintain queue order.
 * It returns a JSON object containing two arrays: one for Counter 1's pending requests and one for Counter 2's.
 *
 * The script sets the content type to JSON and includes the database configuration. It then executes
 * two separate SQL queries, each joining the `requests` table with the `users` table to include the
 * student's full name. Each query filters requests by `counter_number` and a 'pending' `status`,
 * ordering them by `created_at` in ascending order to get the oldest pending requests first, and
 * limiting the results to 10. The fetched data for both counters is then combined into a single
 * JSON response, where each counter has its own array of requests. Robust error handling is included
 * to catch and report any PDO exceptions that occur during database operations.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

try {
    // Join with users table to get student names
    $counter1_sql = "SELECT r.id, r.queue_number, r.document_type, r.status, r.created_at, u.full_name as student_name 
                     FROM requests r 
                     JOIN users u ON r.user_id = u.id 
                     WHERE r.counter_number = 1 AND r.status = 'pending' 
                     ORDER BY r.created_at ASC LIMIT 10";

    $counter2_sql = "SELECT r.id, r.queue_number, r.document_type, r.status, r.created_at, u.full_name as student_name 
                     FROM requests r 
                     JOIN users u ON r.user_id = u.id 
                     WHERE r.counter_number = 2 AND r.status = 'pending' 
                     ORDER BY r.created_at ASC LIMIT 10";

    // Use PDO for consistency
    $counter1_stmt = $pdo->query($counter1_sql);
    $counter2_stmt = $pdo->query($counter2_sql);

    $response = [
        'counter1' => $counter1_stmt->fetchAll(PDO::FETCH_ASSOC),
        'counter2' => $counter2_stmt->fetchAll(PDO::FETCH_ASSOC)
    ];

    echo json_encode($response);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>