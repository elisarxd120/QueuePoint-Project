<?php
/**
 * handlers/contact_handler.php - Processes contact form submissions.
 *
 * This script is responsible for receiving and storing messages submitted through the website's
 * contact form. It securely inserts the contact details and message into the `contact_messages` table
 * in the database. Upon successful submission, the user is redirected to the contact page with a
 * success indicator. In case of a database error, the error is logged, and the user is redirected
 * with an error indicator, providing a clean user experience while preserving error details for debugging.
 *
 * The script includes the database configuration file to establish a PDO connection. It specifically
 * listens for POST requests with the 'savecontact' flag set. It prepares an SQL INSERT statement
 * to add the `name`, `email`, `phone`, `subject`, and `message` from the POST data into the
 * `contact_messages` table. This prepared statement helps prevent SQL injection vulnerabilities.
 * After successful execution, a redirect to `contactPage.html` with `?success=true` is performed.
 * If a `PDOException` occurs during the database operation, the error is logged using `error_log()`,
 * and the user is redirected with `?error=true` instead, ensuring sensitive error details are not
 * exposed directly to the user. The `exit()` call after each `header()` ensures that no further
 * script execution occurs after redirection.
 */
require_once(__DIR__ . '/../config/database.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['savecontact'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) 
                              VALUES (:name, :email, :phone, :subject, :message)");
        
        $stmt->execute([
            ':name' => $_POST['name'],
            ':email' => $_POST['email'],
            ':phone' => $_POST['phone'],
            ':subject' => $_POST['subject'],
            ':message' => $_POST['message']
        ]);
        
        header('Location: ../html/contactPage.html?success=true');
        exit();
        
    } catch(PDOException $e) {
        // Log error but don't display to user
        error_log("Contact form error: " . $e->getMessage());
        header('Location: ../html/contactPage.html?error=true');
        exit();
    }
}
?>