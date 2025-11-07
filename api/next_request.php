<?php
/**
 * api/next_request.php - Manages the transition of a student request to the 'processing' state.
 *
 * This script is responsible for advancing the queue by identifying the next pending request
 * for a given counter number and updating its status to 'processing'. It also handles the
 * completion of any previously processing requests for that same counter, marking them as 'completed'.
 * This ensures that only one request is actively being processed per counter at any given time.
 * The script expects a POST request with a JSON payload containing the `counter` number.
 *
 * The script begins by including the database configuration and setting the content type to JSON.
 * It decodes the incoming JSON request to extract and validate the `counter` number (must be 1 or 2).
 * A database transaction is initiated to ensure atomicity of the operations. It first selects the
 * oldest pending request for the specified counter. If a request is found, its status is updated to
 * 'processing'. Concurrently, any other request previously in 'processing' state for the same counter
 * (excluding the newly processing one) is marked as 'completed'. The transaction is then committed.
 * If no pending requests are found, a corresponding message is returned. Robust error handling for
 * PDO exceptions is included, which will rollback the transaction in case of an error.
 */
require_once(__DIR__ . '/../config/database.php');

header('Content-Type: application/json');

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
$counter = isset($data['counter']) ? intval($data['counter']) : 0;

if ($counter != 1 && $counter != 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid counter number']);
    exit;
}

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Get the next pending request for this counter
    $stmt = $pdo->prepare("SELECT id, queue_number FROM requests 
                          WHERE counter_number = ? AND status = 'pending' 
                          ORDER BY created_at ASC LIMIT 1");
    $stmt->execute([$counter]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($request) {
        // Update the request status to 'processing'
        $update = $pdo->prepare("UPDATE requests SET status = 'processing' WHERE id = ?");
        $update->execute([$request['id']]);
        
        // Mark any previously processing requests as completed
        $complete = $pdo->prepare("UPDATE requests SET status = 'completed' 
                                  WHERE counter_number = ? AND status = 'processing' 
                                  AND id != ?");
        $complete->execute([$counter, $request['id']]);
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Next request is now being processed',
            'queue_number' => $request['queue_number']
        ]);
    } else {
        // No pending requests
        $pdo->commit();
        echo json_encode(['success' => false, 'message' => 'No pending requests for this counter']);
    }
} catch(PDOException $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>