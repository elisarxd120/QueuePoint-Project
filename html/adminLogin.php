<?php
/**
 * html/adminLogin.php - Administrator Login Page.
 *
 * This file provides the graphical user interface for administrators to log into the QueuePoint
 * system. It includes a login form that collects a username and password, which are then sent
 * to `handlers/admin_handler.php` for authentication. The page also handles and displays error
 * messages if the login attempt fails, ensuring proper feedback to the user without revealing
 * sensitive information.
 *
 * The PHP block at the top manages the session, checking if an administrator is already logged in
 * and redirecting them to the dashboard if true. It also retrieves and processes any error flags
 * passed via GET parameters from a failed login attempt, displaying a corresponding error message.
 * The HTML structure is built using Bootstrap 5 for a clean, responsive design. It includes custom
 * inline CSS for specific styling of the login card and form elements, overriding some default
 * global styles to provide a distinct look for the login page. The form uses a POST method to submit
 * credentials securely. A Bootstrap JavaScript bundle is included for overall UI functionality.
 */
session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: adminDashboard.php');
    exit();
}

// Get error message if any
$error = isset($_GET['error']) ? intval($_GET['error']) : 0;
$errorMsg = '';

if ($error === 1) {
    $errorMsg = 'Invalid username or password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | CvSU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../styles/global.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-image: url("../assets/cvsuBG-upscaled.jpeg");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        .card {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        .card-body {
            padding: 2.5rem;
        }
        .card h2 {
            color: var(--primary-color);
            font-weight: 600;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 77, 64, 0.25);
        }
        .alert-danger {
            background-color: #f8d7da;
            border-color: #f5c2c7;
            color: #842029;
            border-left: 5px solid #dc3545;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="text-center mb-4">Admin Login</h2>
                        <?php if ($errorMsg): ?>
                            <div class="alert alert-danger"><?php echo $errorMsg; ?></div>
                        <?php endif; ?>
                        <form action="../handlers/admin_handler.php" method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>