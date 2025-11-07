<?php
/**
 * handlers/logout.php - Handles the administrator logout process.
 *
 * This script is responsible for securely ending an administrator's session, effectively logging
 * them out of the system. It destroys all session data associated with the current user,
 * ensuring that sensitive information is cleared and unauthorized access is prevented after logout.
 * Following the session termination, it redirects the user to the administrator login page.
 *
 * The script initiates the session by calling `session_start()`. It then immediately terminates
 * the current session and unsets all session variables using `session_destroy()`. This action
 * ensures that the administrator's logged-in state is cleared. After destroying the session,
 * the script sends an HTTP `Location` header to redirect the user to `adminLogin.php`,
 * prompting them to re-authenticate if they wish to access the admin dashboard again. The `exit()`
 * call after the `header()` function is crucial to ensure that no further code is executed,
 * preventing potential security vulnerabilities or unintended behavior.
 */
session_start();
session_destroy();
header('Location: ../html/adminLogin.php');
exit();
?>