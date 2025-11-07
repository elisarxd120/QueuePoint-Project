<?php
/**
 * html/adminDashboard.php - Administrator Dashboard for Request Management.
 *
 * This file serves as the main administrative interface for managing student requests.
 * It provides a comprehensive overview of current request statistics, a dynamic table
 * of all requests with filtering and searching capabilities, and a modal for viewing
 * and updating individual request details. The dashboard auto-refreshes to provide
 * real-time information to administrators.
 *
 * The PHP section at the top handles session management, including CSRF token generation
 * and admin authentication, redirecting to the login page if the user is not authenticated.
 * The HTML structure utilizes Bootstrap 5 for a responsive and modern layout. It includes
 * links to `global.css` for overall styling. The page features four cards displaying
 * summary statistics (Today's Requests, Pending, Processing, Completed) which are updated
 * via JavaScript fetching data from `api/get_request_stats.php`. The main request table is
 * dynamically populated and refreshed by `loadUnifiedRequests()` from `api/get_request_history.php`,
 * supporting filters for status and counter, and a search input. A Bootstrap modal (`requestModal`)
 * is used to display detailed information about a request, fetched from `api/get_request_details.php`,
 * and allows administrators to update the request status via `api/update_request_status.php`. Auto-refresh
 * intervals are set for both the table and statistics.
 */
session_start();

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminLogin.php');
    exit();
}

// You can also fetch dynamic data here
$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// At the top, fetch counter information
$counters = [1, 2]; // This could come from a database query
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | CvSU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="../styles/global.css" rel="stylesheet">
    <style>
        body {
            background-image: none;
            background-color: var(--background-light);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary-theme">
        <div class="container">
            <a class="navbar-brand" href="#">CvSU Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../handlers/logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Request Management</h2>
        <div class="row mt-4 mb-4">
            <div class="col-md-3">
                <div class="card dashboard-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Today's Requests</h5>
                        <h2 id="today-count" class="current-number">0</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Pending</h5>
                        <h2 id="pending-count" class="current-number">0</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Processing</h5>
                        <h2 id="processing-count" class="current-number">0</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card dashboard-card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Completed</h5>
                        <h2 id="completed-count" class="current-number">0</h2>
                    </div>
                </div>
            </div>
        </div>
        <small class="d-block text-muted mb-3">Auto-refreshing stats and table every 5 seconds...</small>
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn admin-btn-outline-primary me-2" id="refresh-requests-btn" title="Refresh Requests"><i class="fas fa-sync-alt"></i> Refresh</button>
                    <select id="status-filter" class="form-select form-select-sm me-2" style="width: 140px;">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <select id="counter-filter" class="form-select form-select-sm me-2" style="width: 120px;">
                        <option value="">All Counters</option>
                        <option value="1">Counter 1</option>
                        <option value="2">Counter 2</option>
                    </select>
                </div>
                <input type="text" id="search-requests-input" class="form-control form-control-sm" placeholder="Search by name or ID" style="width: 200px;">
            </div>
            <div class="card-body">
                <div id="requests-table"></div>
            </div>
        </div>
    </div>

    <script>
    function loadUnifiedRequests() {
            const status = document.getElementById('status-filter').value;
            const counter = document.getElementById('counter-filter').value;
        const search = document.getElementById('search-requests-input').value;
            let queryParams = [];
        if (status) queryParams.push(`status=${encodeURIComponent(status)}`);
        if (counter) queryParams.push(`counter=${encodeURIComponent(counter)}`);
        if (search) queryParams.push(`search=${encodeURIComponent(search)}`);
            const queryString = queryParams.length > 0 ? `?${queryParams.join('&')}` : '';
            fetch(`../api/get_request_history.php${queryString}`)
            .then(response => response.json())
                .then(data => {
                    if (!data || !data.requests) {
                    document.getElementById('requests-table').innerHTML = '<p>No requests found.</p>';
                return;
            }
            let html = '<table class="table table-striped"><thead><tr><th>Queue #</th><th>Name</th><th>Student ID</th><th>Document</th><th>Counter</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
                data.requests.forEach(request => {
                const date = new Date(request.created_at);
                const formattedDate = date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
                let statusBadgeClass = '';
                switch(request.status) {
                        case 'pending': statusBadgeClass = 'bg-warning-admin'; break;
                        case 'processing': statusBadgeClass = 'bg-primary-admin'; break;
                        case 'completed': statusBadgeClass = 'bg-success-admin'; break;
                        case 'cancelled': statusBadgeClass = 'bg-danger-admin'; break;
                    }
                html += `<tr>
                    <td>${request.queue_number}</td>
                    <td>${request.student_name}</td>
                    <td>${request.student_number}</td>
                    <td>${request.document_type}</td>
                    <td>${request.counter_number}</td>
                    <td><span class="badge ${statusBadgeClass}">${request.status}</span></td>
                    <td>${formattedDate}</td>
                        <td><button class='btn btn-sm admin-btn-primary view-details-btn' data-request-id='${request.id}'>View Details</button></td>
                </tr>`;
            });
            html += '</tbody></table>';
                document.getElementById('requests-table').innerHTML = html;
                // Attach event listeners for View Details
                document.querySelectorAll('.view-details-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const requestId = this.getAttribute('data-request-id');
                        console.log('View Details clicked for request:', requestId);
                        showRequestModal(requestId);
                    });
                });
            });
    }
    document.getElementById('refresh-requests-btn').addEventListener('click', loadUnifiedRequests);
    document.getElementById('status-filter').addEventListener('change', loadUnifiedRequests);
    document.getElementById('counter-filter').addEventListener('change', loadUnifiedRequests);
    document.getElementById('search-requests-input').addEventListener('input', function() {
        setTimeout(loadUnifiedRequests, 300);
    });
    // Initial load
    loadUnifiedRequests();
    updateDashboardStats();

    // Add to your refresh interval to update both table and stats
    setInterval(() => {
        loadUnifiedRequests();
        updateDashboardStats();
        }, 5000);
    </script>

    <!-- Modal HTML -->
    <div class="modal fade" id="requestModal" tabindex="-1" aria-labelledby="requestModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="requestModalLabel">Request Details</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
          <div class="modal-body" id="request-modal-body">
            <!-- Details will be loaded here -->
        </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            <button type="button" class="btn admin-btn-primary" id="save-status-btn">Save Status</button>
            </div>
        </div>
    </div>
</div>

    <script>
    let currentRequestId = null;
    let currentStatus = null;
    let requestModalInstance; // Declare a variable for the modal instance

    // Function to update dashboard statistics (Moved to top)
function updateDashboardStats() {
    fetch('../api/get_request_stats.php')
        .then(response => response.json())
        .then(data => {
            // if (data.success) { // This condition is removed as get_request_stats.php does not return a 'success' field
                document.getElementById('today-count').textContent = data.today;
                document.getElementById('pending-count').textContent = data.pending;
                document.getElementById('processing-count').textContent = data.processing;
                document.getElementById('completed-count').textContent = data.completed;
            // }
        })
        .catch(error => console.error('Error fetching dashboard stats:', error));
}

    document.addEventListener('DOMContentLoaded', function() {
        loadUnifiedRequests();
updateDashboardStats();

        // Initialize the modal once when the DOM is ready
        const requestModalElement = document.getElementById('requestModal');
        requestModalInstance = new bootstrap.Modal(requestModalElement); // Initialize here

        // Set interval for auto-refresh
setInterval(() => {
            loadUnifiedRequests();
    updateDashboardStats();
}, 5000);
    });

    function showRequestModal(requestId) {
        console.log('showRequestModal called with requestId:', requestId);
        currentRequestId = requestId;
        document.getElementById('request-modal-body').innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'; // Add loading indicator
        fetch(`../api/get_request_details.php?id=${requestId}`)
            .then(response => {
                console.log('API response received:', response);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('API data processed:', data);
                if (!data || !data.request) {
                    document.getElementById('request-modal-body').innerHTML = '<div class="alert alert-danger">Could not load request details. No data or request object found.</div>';
                    console.error('No request data found in API response:', data);
                    return;
                }
                const req = data.request;
                currentStatus = req.status;
                document.getElementById('request-modal-body').innerHTML = `
                    <p><strong>Name:</strong> ${req.student_name}</p>
                    <p><strong>Student Number:</strong> ${req.student_number}</p>
                    <p><strong>Document Type:</strong> ${req.document_type}</p>
                    <p><strong>Queue Number:</strong> ${req.queue_number}</p>
                    <p><strong>Counter Number:</strong> ${req.counter_number}</p>
                    <p><strong>Date Requested:</strong> ${new Date(req.created_at).toLocaleString()}</p>
                    <p><strong>Course:</strong> ${req.course || 'N/A'}</p>
                    <p><strong>Section:</strong> ${req.section || 'N/A'}</p>
                    <p><strong>Year Attended:</strong> ${req.year_attended || 'N/A'}</p>
                    <div class="mb-3">
                        <label for="status-select" class="form-label">Update Status:</label>
                        <select class="form-select" id="status-select">
                            <option value="pending" ${req.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="processing" ${req.status === 'processing' ? 'selected' : ''}>Processing</option>
                            <option value="completed" ${req.status === 'completed' ? 'selected' : ''}>Completed</option>
                            <option value="cancelled" ${req.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                    </div>
                `;
                requestModalInstance.show(); // Use the pre-initialized instance
            })
            .catch(error => {
                console.error('Error fetching request details:', error);
                document.getElementById('request-modal-body').innerHTML = '<div class="alert alert-danger">Failed to load request details: ' + error.message + '</div>';
                requestModalInstance.show(); // Use the pre-initialized instance
            });
    }

    document.getElementById('save-status-btn').addEventListener('click', function() {
        const newStatus = document.getElementById('status-select').value;
        if (currentRequestId && newStatus) {
            console.log(`Updating request ${currentRequestId} to status: ${newStatus}`);
            const csrfToken = '<?php echo $_SESSION['csrf_token']; ?>';

            fetch('../api/update_request_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
        },
                body: JSON.stringify({ requestId: currentRequestId, status: newStatus })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
                    alert('Status updated successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('requestModal')).hide();
                    loadUnifiedRequests(); // Refresh the table after update
                    updateDashboardStats(); // Refresh dashboard stats after update
        } else {
                    alert('Error updating status: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
                console.error('Error saving status:', error);
                alert('Failed to save status.');
            });
        }
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>