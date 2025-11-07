<?php
/**
 * api/get_current_numbers.php - Retrieves the current queue numbers being processed at each counter.
 *
 * This script is designed to fetch the most recent queue number that is currently in the 'processing'
 * status for both Counter 1 and Counter 2. It provides real-time updates for display on a queue
 * management dashboard or public display, ensuring users see the current number being served.
 * The response is a JSON object containing the current queue numbers for each counter, or null
 * if no request is currently being processed at a particular counter.
 *
 * The script establishes a database connection via `database.php`. It then executes two separate
 * SQL queries: one for Counter 1 and one for Counter 2. Each query selects the `queue_number`
 * from the `requests` table where the `status` is 'processing' and orders the results by `created_at`
 * in descending order, limiting to one result to get the latest. The fetched data is then packaged
 * into a JSON response with 'success' status and the respective `counter1_number` and `counter2_number`.
 * Proper PDO exception handling is included to manage database errors.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

try {
    $pdo = get_db_connection(); // Explicitly get the PDO connection

    // Get the current processing request for each counter
    $counter1_sql = "SELECT queue_number FROM requests 
                    WHERE counter_number = 1 AND status = 'processing' 
                    ORDER BY created_at DESC LIMIT 1";
                    
    $counter2_sql = "SELECT queue_number FROM requests 
                    WHERE counter_number = 2 AND status = 'processing' 
                    ORDER BY created_at DESC LIMIT 1";
    
    $counter1_stmt = $pdo->query($counter1_sql);
    $counter2_stmt = $pdo->query($counter2_sql);
    
    $counter1 = $counter1_stmt->fetch(PDO::FETCH_ASSOC);
    $counter2 = $counter2_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'counter1_number' => $counter1 ? $counter1['queue_number'] : null,
        'counter2_number' => $counter2 ? $counter2['queue_number'] : null
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>