<?php
/**
 * html/requestPage.php - Student Document Request Form and Confirmation Page.
 *
 * This file provides the interface for students to submit document requests and serves as a confirmation
 * page after successful submission. It dynamically pre-fills student information if available,
 * validates input, and displays a confirmation modal with the assigned queue details.
 * The form uses client-side validation and a progress bar for a better user experience.
 *
 * The PHP block at the top handles session data for displaying the confirmation modal and form errors.
 * It retrieves and then clears `request_data` and `form_error` from the session to ensure they are
 * shown only once. The HTML structure includes Bootstrap for styling and responsiveness, and links
 * to `global.css` and `requestPage.css`. The main content is a `Document Request Form` where students
 * input their personal and request details. The form fields are pre-populated if `formData` is available
 * from a previous submission attempt. JavaScript is used for an autofill feature (fetching user data
 * by student number from `api/get_user_by_student_number.php`) and a dynamic progress bar that indicates
 * form completion. After form submission (handled by `handlers/request_handler.php`), a Bootstrap modal
 * displays the `studentName`, `document`, `counterNumber`, and `queueID` from the session.
 * The page also includes a consistent navigation bar and a detailed footer.
 */
session_start();
// Step 2: Check for confirmation data in the session
$showModal = false;
$modalData = null;
if (isset($_SESSION['request_data'])) {
    $showModal = true;
    $modalData = $_SESSION['request_data'];
    unset($_SESSION['request_data']); // Only show once
}
// Error feedback
$formError = '';
if (isset($_SESSION['form_error'])) {
    $formError = $_SESSION['form_error'];
    unset($_SESSION['form_error']);
}
// Repopulate form data
$formData = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];
if (isset($_SESSION['form_data'])) unset($_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Form | QueuePoint</title>
    <meta name="keywords" content="QueuePoint Form Request, QueuePoint File Request, Document Request">
    <meta name="description" content="Request academic documents online from QueuePoint. Easy and efficient document processing system.">
    <meta name="author" content="Group RedRivon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../assets/qpointlogo.png" type="image/png">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Global CSS -->
    <link rel="stylesheet" href="../styles/global.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../styles/requestPage.css">
</head>
<body>

<!-- Navigation Bar -->
<header class="navbar navbar-expand-lg navbar-dark bg-primary-theme px-4">
    <a class="navbar-brand" href="landingPage.html">
        <img src="../assets/qpointlogo.png" alt="QueuePoint Logo" height="45"> QueuePoint
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="landingPage.html">Home</a></li>
            <li class="nav-item"><a class="nav-link active" aria-current="page" href="requestPage.php">Request</a></li>
            <li class="nav-item"><a class="nav-link" href="aboutUs.html">About Us</a></li>
            <li class="nav-item"><a class="nav-link" href="contactPage.html">Contact</a></li>
        </ul>
    </div>
</header>

<div class="page-wrapper">
<!-- Request Form Section -->
<div class="container form-container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg p-4">
                <h2 class="text-center mb-4">Document Request Form</h2>
                <?php if ($formError): ?>
                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($formError); ?></div>
                <?php endif; ?>
                <div class="progress mb-4">
                    <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                </div>
                <form action="../handlers/request_handler.php" method="POST" id="requestForm">
                    <div id="autofill-message" class="alert alert-info d-none" role="alert"></div>
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="studentName" id="studentNameLabel">Full Name</label>
                                <input type="text" id="studentName" name="studentName" class="form-control" required pattern="[A-Za-z.\s'-]+" title="Please enter a valid name (letters, spaces, periods, apostrophes, and hyphens only)" aria-labelledby="studentNameLabel" aria-describedby="studentNameHelp" value="<?php echo isset($formData['studentName']) ? htmlspecialchars($formData['studentName']) : ''; ?>">
                                <small id="studentNameHelp" class="form-text text-muted">Example: Juan Dela Cruz</small>
                            </div>

                            <div class="form-group mb-3">
                                <label for="studentNum">Student Number</label>
                                <input type="text" id="studentNum" name="studentNum" class="form-control" required pattern="\d{9}" title="Format: YYYYXXXXX" value="<?php echo isset($formData['studentNum']) ? htmlspecialchars($formData['studentNum']) : ''; ?>">
                                <small class="form-text text-muted">Example: 202012345</small>
                            </div>

                            <div class="form-group mb-3">
                                <label for="year_attended">Year Attended</label>
                                <input type="number" id="year_attended" name="year_attended" class="form-control" required min="1900" max="<?php echo date('Y'); ?>" value="<?php echo isset($formData['year_attended']) ? htmlspecialchars($formData['year_attended']) : ''; ?>">
                                <small class="form-text text-muted">Example: 2020</small>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="course">Course</label>
                                <select name="course" id="course" class="form-control" required>
                                    <option value="">Select your course</option>
                                    <option value="BSIT" <?php echo (isset($formData['course']) && $formData['course'] == 'BSIT') ? 'selected' : ''; ?>>Bachelor of Science in Information Technology</option>
                                    <option value="BSCS" <?php echo (isset($formData['course']) && $formData['course'] == 'BSCS') ? 'selected' : ''; ?>>Bachelor of Science in Computer Science</option>
                                    <option value="BSCE" <?php echo (isset($formData['course']) && $formData['course'] == 'BSCE') ? 'selected' : ''; ?>>Bachelor of Science in Civil Engineering</option>
                                    <!-- Add more courses as needed -->
                                </select>
                                <small class="form-text text-muted">Options: BSIT, BSCS, BSCE, etc.</small>
                            </div>

                            <div class="form-group mb-3">
                                <label for="section">Section</label>
                                <input type="text" id="section" name="section" class="form-control" required pattern="[A-Z0-9-]+" title="Format: Section ID (e.g., A-1)" value="<?php echo isset($formData['section']) ? htmlspecialchars($formData['section']) : ''; ?>">
                                <small class="form-text text-muted">Example: 1-1, 2-2, 3-3</small>
                            </div>

                            <div class="form-group mb-3">
                                <label for="request">Document Type</label>
                                <select name="request" id="request" class="form-control" required>
                                    <option value="">Select a Document</option>
                                    <option value="COR" <?php echo (isset($formData['request']) && $formData['request'] == 'COR') ? 'selected' : ''; ?>>Certificate of Registration (COR) — Counter 1</option>
                                    <option value="SF10" <?php echo (isset($formData['request']) && $formData['request'] == 'SF10') ? 'selected' : ''; ?>>Form 137/SF10 — Counter 1</option>
                                    <option value="Certificate of Good Moral" <?php echo (isset($formData['request']) && $formData['request'] == 'Certificate of Good Moral') ? 'selected' : ''; ?>>Certificate of Good Moral — Counter 1</option>
                                    <option value="Certificate of Grades" <?php echo (isset($formData['request']) && $formData['request'] == 'Certificate of Grades') ? 'selected' : ''; ?>>Certificate of Grades (COG) — Counter 2</option>
                                    <option value="Trecord" <?php echo (isset($formData['request']) && $formData['request'] == 'Trecord') ? 'selected' : ''; ?>>Transcript of Records — Counter 2</option>
                                    <option value="Diploma" <?php echo (isset($formData['request']) && $formData['request'] == 'Diploma') ? 'selected' : ''; ?>>Diploma — Counter 2</option>
                                </select>
                                <small class="form-text text-muted">Options: COR, SF10, Goodmoral, TOR, Diploma</small>
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="save" class="btn btn-primary mt-3 w-100" id="submitBtn">Submit Request</button>
                </form>
            </div>
        </div>
    </div>
</div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Request Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmationModalLabel">Request Submitted!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p><strong>Name:</strong> <?php echo isset($modalData['studentName']) ? htmlspecialchars($modalData['studentName']) : ''; ?></p>
        <p><strong>Document:</strong> <?php echo isset($modalData['document']) ? htmlspecialchars($modalData['document']) : ''; ?></p>
        <p><strong>Counter Number:</strong> <?php echo isset($modalData['counterNumber']) ? htmlspecialchars($modalData['counterNumber']) : ''; ?></p>
        <p><strong>Queue Number:</strong> <span class="text-success fw-bold"><?php echo isset($modalData['queueID']) ? htmlspecialchars($modalData['queueID']) : ''; ?></span></p>
        <p class="mt-3 modal-info-text">Please keep your queue number for reference. You can check your status on the Queue Display section.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
      </div>
    </div>
  </div>
</div>

<?php if ($showModal): ?>
<script>
window.addEventListener('DOMContentLoaded', function() {
    var confirmationModal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    confirmationModal.show();
});
</script>
<?php endif; ?>

<script>
// Autofill user info if student number exists
const studentNumInput = document.getElementById('studentNum');
const autofillMsg = document.getElementById('autofill-message');
studentNumInput.addEventListener('blur', function() {
    const studentNum = studentNumInput.value.trim();
    if (/^\d{9}$/.test(studentNum)) {
        fetch(`../api/get_user_by_student_number.php?student_number=${encodeURIComponent(studentNum)}`)
            .then(response => response.json())
            .then(data => {
                if (data.user) {
                    document.getElementById('studentName').value = data.user.full_name;
                    document.getElementById('course').value = data.user.course;
                    document.getElementById('section').value = data.user.section;
                    document.getElementById('year_attended').value = data.user.year_attended;
                    autofillMsg.textContent = 'We found your previous info. You can update it if needed.';
                    autofillMsg.classList.remove('d-none');
                } else {
                    autofillMsg.classList.add('d-none');
                }
            });
    } else {
        autofillMsg.classList.add('d-none');
    }
});

// Form progress bar logic
const requestForm = document.getElementById('requestForm');
const progressBar = document.querySelector('.progress-bar');
const requiredInputs = requestForm.querySelectorAll('[required]');

function updateProgressBar() {
    let filledFields = 0;
    requiredInputs.forEach(input => {
        if (input.type === 'text' || input.type === 'number') {
            if (input.value.trim() !== '') {
                filledFields++;
            }
        } else if (input.tagName === 'SELECT') {
            if (input.value !== '') {
                filledFields++;
            }
        }
    });
    
    const progress = (filledFields / requiredInputs.length) * 100;
    progressBar.style.width = progress + '%';
    progressBar.setAttribute('aria-valuenow', progress);
}

// Add event listeners to all required fields
requiredInputs.forEach(input => {
    input.addEventListener('input', updateProgressBar);
    input.addEventListener('change', updateProgressBar); // For select elements
});

// Initial update on page load
updateProgressBar();
</script>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h4>Cavite State University</h4>
                <p>Building futures, one student at a time.</p>
                <p><i class="fas fa-map-marker-alt"></i> Soldiers Hills IV, Molino VI, Bacoor City, Cavite</p>
                <p><i class="fas fa-phone-alt"></i> (046) 476 5029</p>
                <p><i class="fas fa-envelope"></i> <a href="mailto:cvsubacoor@cvsu.edu.ph" class="text-decoration-none text-light">cvsubacoor@cvsu.edu.ph</a></p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="landingPage.html">Home</a></li>
                    <li><a href="requestPage.php">Request Document</a></li>
                    <li><a href="aboutUs.html">About Us</a></li>
                    <li><a href="contactPage.html">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Follow Us</h4>
                <ul class="footer-links">
                    <li><a href="https://www.facebook.com/share/16NkS74d7v/" class="text-light"><i class="fab fa-facebook-f"></i> Facebook</a></li>
                    <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                    <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                </ul>
            </div>
        </div>
        <hr>
        <div class="text-center py-3">
            <p>&copy; 2025 Cavite State University. All Rights Reserved.</p>
        </div>
    </div>
</footer>

</body>
</html>
