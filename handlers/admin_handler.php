<?php
/**
 * handlers/admin_handler.php - Handles administrator login authentication.
 *
 * This script is responsible for authenticating administrator credentials submitted via a login form.
 * It processes POST requests containing a username and password, verifies them against predefined
 * (or database-stored, in a production environment) credentials, and manages the session to grant
 * or deny access to the admin dashboard. Upon successful login, it sets session variables for the
 * administrator and redirects to the dashboard; otherwise, it redirects back to the login page with an error.
 *
 * The script initiates a session and includes the database configuration (though not directly used
 * for authentication in its current simplified form). It checks if the request method is POST.
 * It retrieves the submitted `username` and `password` from the POST data. Currently, for demonstration
 * purposes, it uses hardcoded credentials ('admin' and 'admin123'). In a real application, this would
 * involve querying a database and securely verifying hashed passwords. If the credentials match,
 * `admin_id` and `admin_name` are set in the session, and the administrator is redirected to
 * `adminDashboard.php`. If authentication fails, the user is redirected to `adminLogin.html` with
 * an error flag. The script ensures an `exit()` call after redirection to prevent further script execution.
 */
session_start();
require_once(__DIR__ . '/../config/database.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // For testing purposes only - in production, use proper authentication
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_name'] = 'Administrator';
        header('Location: ../html/adminDashboard.php');
        exit();
    } else {
        header('Location: ../html/adminLogin.html?error=1');
        exit();
    }
}
?>