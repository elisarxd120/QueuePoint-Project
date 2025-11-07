<?php
/**
 * api/get_request_history.php - Retrieves a historical list of student requests with filtering capabilities.
 *
 * This script provides a comprehensive list of student requests from the database, allowing for
 * filtering by status, counter number, and date. It is primarily used for displaying request history
 * on administrative dashboards, enabling staff to review past and present requests. The script
 * expects GET parameters for `status`, `counter`, `date`, and `limit`, and returns a JSON array
 * of request records, each including student and document details.
 *
 * The script begins by setting up the database connection and JSON content header. It then retrieves
 * and sanitizes optional filter parameters from the GET request. A dynamic SQL query is constructed
 * by joining the `requests` and `users` tables to fetch a wide range of details for each request.
 * Conditional `WHERE` clauses are added based on the provided filters (`status`, `counter`, `date`),
 * and the query is ordered by `created_at` in descending order, with a default `LIMIT` of 50 records.
 * The results are fetched as an associative array and returned as a JSON response. Robust error
 * handling is included to catch and report PDO exceptions.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

try {
    // Get filter parameters from query string
    $status = isset($_GET['status']) ? $_GET['status'] : null;
    $counter = isset($_GET['counter']) ? intval($_GET['counter']) : null;
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50; // Default to 50 records
    
    // Build the query with optional filters
    $sql = "SELECT r.id, r.queue_number, r.document_type, r.counter_number, r.status, 
                  r.created_at, u.full_name as student_name, u.student_number 
           FROM requests r 
           JOIN users u ON r.user_id = u.id";
    
    $whereConditions = [];
    $params = [];
    
    if ($status) {
        $whereConditions[] = "r.status = ?";
        $params[] = $status;
    }
    
    if ($counter) {
        $whereConditions[] = "r.counter_number = ?";
        $params[] = $counter;
    }
    
    if ($date) {
        $whereConditions[] = "DATE(r.created_at) = ?";
        $params[] = $date;
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Fix: Use the limit value directly in the SQL instead of as a parameter
    $sql .= " ORDER BY r.created_at DESC LIMIT $limit";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $response = [
        'requests' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ];
    
    echo json_encode($response);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
