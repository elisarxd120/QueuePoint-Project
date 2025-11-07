<?php
/**
 * api/get_request_stats.php - Provides statistical counts of student requests by status and for today.
 *
 * This script is crucial for populating the dashboard statistics, offering an overview of the current
 * state of student requests. It calculates the total number of requests made today and separate counts
 * for requests in 'pending', 'processing', 'completed', and 'cancelled' statuses. The script returns
 * these aggregated counts as a JSON object, enabling dynamic updates on the admin dashboard.
 *
 * The script establishes a database connection and sets the content type to JSON. It first retrieves
 * the current date to filter requests made on the present day. Two main SQL queries are executed:
 * one to count all requests created today, and another to group and count requests by their `status`.
 * The results are then compiled into an associative array with clear keys for each statistic (`today`,
 * `pending`, `processing`, `completed`, ``cancelled`). This array is then encoded as a JSON object
 * and echoed as the response. Robust error handling is included to catch PDO exceptions during database operations.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

try {
    // Get today's date in Y-m-d format
    $today = date('Y-m-d');
    
    // Count today's requests
    $today_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM requests WHERE DATE(created_at) = ?");
    $today_stmt->execute([$today]);
    $today_count = $today_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Count requests by status
    $status_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM requests GROUP BY status");
    $status_stmt->execute();
    $status_counts = [];
    
    while ($row = $status_stmt->fetch(PDO::FETCH_ASSOC)) {
        $status_counts[$row['status']] = $row['count'];
    }
    
    $response = [
        'today' => $today_count,
        'pending' => $status_counts['pending'] ?? 0,
        'processing' => $status_counts['processing'] ?? 0,
        'completed' => $status_counts['completed'] ?? 0,
        'cancelled' => $status_counts['cancelled'] ?? 0
    ];
    
    echo json_encode($response);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>