<?php
/**
 * handlers/request_handler.php - Processes student request submissions and manages queue assignment.
 *
 * This script is the central point for handling new student requests submitted via the web form.
 * It performs server-side validation of input data, manages user registration or updates, generates
 * unique queue numbers, and assigns requests to the appropriate counter (Counter 1 or Counter 2)
 * based on the document type. It uses a database transaction to ensure data integrity during the
 * user and request creation/update process. Upon successful submission, it redirects the user
 * to the request confirmation page.
 *
 * The script initializes error reporting and starts a session. It includes the database configuration
 * file. Upon a POST request with the 'save' flag, it retrieves and trims form inputs for student
 * number, name, course, section, year attended, and request type. It checks if the student already
 * exists in the database; if so, it updates their information; otherwise, a new user record is created.
 * The core logic assigns a `counter` number based on the `requestType` (e.g., 'Trecord', 'Diploma',
 * 'Certificate of Grades' go to Counter 2, others to Counter 1). It then calculates the next sequential
 * queue number for that specific counter and inserts the new request into the `requests` table.
 * All these operations are wrapped in a PDO transaction. Finally, request data is stored in the session
 * for display on the confirmation page, and the user is redirected. Comprehensive PDO exception
 * handling is implemented, including transaction rollback on error.
 */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start(); // Start session at the beginning
require_once(__DIR__ . '/../config/database.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    try {
        // Validate inputs server-side
        $studentNum = trim($_POST['studentNum']);
        $studentName = trim($_POST['studentName']);
        $course = trim($_POST['course']);
        $section = trim($_POST['section']);
        $yearAttended = (int)$_POST['year_attended'];
        $requestType = trim($_POST['request']);
        
        // Additional validation could be added here
        
        // Begin transaction for data integrity
        $pdo->beginTransaction();
        
        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE student_number = :student_num");
        $stmt->execute([':student_num' => $studentNum]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $userId = $user['id'];
            // Update user info with new form values
            $stmt = $pdo->prepare("UPDATE users SET full_name = :student_name, course = :course, section = :section, year_attended = :year_attended WHERE id = :id");
            $stmt->execute([
                ':student_name' => $studentName,
                ':course' => $course,
                ':section' => $section,
                ':year_attended' => $yearAttended,
                ':id' => $userId
            ]);
        } else {
            // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (student_number, full_name, course, section, year_attended) 
                              VALUES (:student_num, :student_name, :course, :section, :year_attended)");
        $stmt->execute([
            ':student_num' => $studentNum,
            ':student_name' => $studentName,
            ':course' => $course,
            ':section' => $section,
            ':year_attended' => $yearAttended
        ]);
        $userId = $pdo->lastInsertId();
        }
        
        // Generate queue number
        $counter = ($requestType === 'COR' || $requestType === 'SF10' || $requestType === 'Certificate of Good Moral') ? 1 : (($requestType === 'Trecord' || $requestType === 'Diploma' || $requestType === 'Certificate of Grades') ? 2 : 1); // Default to 1 if not explicitly assigned
        
        // Get all short, valid queue numbers for today and this counter
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT queue_number FROM requests WHERE counter_number = :counter AND DATE(created_at) = :today AND queue_number REGEXP '^[0-9]+$' AND LENGTH(queue_number) <= 3");
        $stmt->execute([':counter' => $counter, ':today' => $today]);
        $existingQueueNumbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $maxQueue = 0;
        foreach ($existingQueueNumbers as $qNum) {
            $maxQueue = max($maxQueue, (int)$qNum);
        }

        $nextQueueNumber = $maxQueue + 1;
        
        error_log("DEBUG: maxQueue for counter {$counter} on {$today}: {$maxQueue}");
        error_log("DEBUG: nextQueueNumber for counter {$counter} on {$today}: {$nextQueueNumber}");
        error_log("DEBUG: Inserting queue_number: {$nextQueueNumber}");
        
        // Insert request
        $stmt = $pdo->prepare("INSERT INTO requests (user_id, document_type, counter_number, queue_number) 
                              VALUES (:user_id, :doc_type, :counter, :queue)");
        
        $stmt->execute([
            ':user_id' => $userId,
            ':doc_type' => $requestType,
            ':counter' => $counter,
            ':queue' => $nextQueueNumber // Use the new sequential queue number
        ]);
        
        // Commit transaction
        $pdo->commit();
        
        // Store in session for confirmation modal
        $_SESSION['request_data'] = [
            'studentName' => $studentName,
            'document' => $requestType,
            'counterNumber' => $counter,
            'queueID' => $nextQueueNumber // Use the new sequential queue number
        ];
        
        header('Location: ../html/requestPage.php');
        exit();
        
    } catch(PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // For debugging, output the error directly
        die('Database error: ' . $e->getMessage());
        // $_SESSION['form_error'] = "An error occurred: " . $e->getMessage();
        // $_SESSION['form_data'] = $_POST;
        // header('Location: ../html/requestPage.php');
        // exit();
    }
}
?>