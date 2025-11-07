<?php
/**
 * api/get_user_by_student_number.php - Retrieves user details based on a student number.
 *
 * This script serves to fetch the full profile of a student from the database using their unique
 * student number. It is typically used for user authentication, pre-filling forms, or displaying
 * student information in various parts of the application where a student number is the primary
 * identifier. The script expects a GET request with the `student_number` as a query parameter.
 * It returns a JSON object containing the user's details or an error message if the student
 * number is missing or the user is not found.
 *
 * The script begins by including the database configuration and setting the content type to JSON.
 * It validates the presence of the `student_number` GET parameter. A prepared SQL statement is
 * used to query the `users` table, ensuring secure and efficient data retrieval. If a user is found,
 * their details are returned as a JSON object under the 'user' key. Error handling is implemented
 * for cases where the student number is not provided, the user is not found, or a database error
 * occurs, returning appropriate HTTP status codes and error messages.
 */
require_once(__DIR__ . '/../config/database.php');
header('Content-Type: application/json');

if (!isset($_GET['student_number'])) {
    echo json_encode(['error' => 'Missing student number']);
    exit();
}
$studentNum = $_GET['student_number'];
try {
    $sql = "SELECT * FROM users WHERE student_number = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$studentNum]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        echo json_encode(['user' => $user]);
    } else {
        echo json_encode(['error' => 'User not found']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} 