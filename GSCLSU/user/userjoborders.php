<?php
// Start session and include database configuration
session_start();
include("../config.php");

// Redirect to login page if user is not logged in
if (!isset($_SESSION['username'])) {
    header("Location: user_login.php");
    exit();
}

// Set username and display name
$username = $_SESSION['username'];
$name = $_SESSION['name'] ?? $username;

// Set the active page for navbar highlighting
$activePage = "joborders";

// Fetch the AccountID of the logged-in user
$stmtUser = $conn->prepare("SELECT AccountID FROM accounts WHERE Username = ?");
$stmtUser->bind_param("s", $username);
$stmtUser->execute();
$userRow = $stmtUser->get_result()->fetch_assoc();
$accountID = $userRow['AccountID'] ?? 0;
$stmtUser->close();

// Check if a specific JobOrder should be opened from dashboard
$openJobOrderId = isset($_GET['open_joborder']) ? intval($_GET['open_joborder']) : null;

// Verify the JobOrder belongs to the current user
if ($openJobOrderId) {
    $stmt = $conn->prepare("SELECT JobOrderID FROM joborders WHERE JobOrderID = ? AND AccountID = ?");
    $stmt->bind_param("ii", $openJobOrderId, $accountID);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // JobOrder doesn't belong to user or doesn't exist
        $openJobOrderId = null;
    }
    $stmt->close();
}

// FIXED: Fetch JobOrder for the logged-in user with correct field names
$stmt = $conn->prepare(
    "SELECT c.JobOrderID, c.JobOrder_Title, c.Description, c.building_name, c.Room, 
            c.Service_type, c.EFname, c.Attachment, c.JobOrder_Date, 
            c.Assigned_to, c.Status 
     FROM joborders c 
     WHERE c.AccountID = ? 
     AND c.Status NOT IN ('Completed', 'Cancelled') 
     ORDER BY c.JobOrder_Date DESC"
);
$stmt->bind_param("i", $accountID);
$stmt->execute();
$jobordersResult = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- FIXED: Better viewport for iOS devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, shrink-to-fit=no">
    <title>Job Order</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f9fafb;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .navbar {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #087830, #3c4142);
            padding: 12px 15px;
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
            position: relative;
            width: 100%;
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo img {
            height: 35px;
            width: auto;
            object-fit: contain;
        }

        .navbar .links {
            display: flex;
            gap: 10px;
            margin-right: auto;
            margin-left: 20px;
        }

        .navbar .links a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 12px;
            border-radius: 5px;
            transition: 0.3s;
            display: flex;
            align-items: center;
            min-height: 44px;
        }

        .navbar .links a.active {
            background: #4ba06f;
            border: 1px solid #07491f;
            box-shadow: 0 4px 6px rgba(0,0,0,0.4);
        }

        .navbar .links a:hover {
            background: #107040;
        }

        .navbar-toggler {
            display: none;
            background: transparent;
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 10px;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            min-height: 44px;
            width: 44px;
            justify-content: center;
            align-items: center;
        }

        .dropdown {
            position: relative;
        }

        .dropdown-toggle {
            cursor: pointer;
            font-size: 14px;
            padding: 8px 12px;
            border-radius: 5px;
            color: white;
            background: transparent;
            border: none;
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: linear-gradient(135deg, #087830, #3c4142);
            min-width: 180px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            overflow: hidden;
            z-index: 1000;
        }

        .dropdown:hover .dropdown-menu,
        .dropdown:focus-within .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 16px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .dropdown-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .joborder-container {
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
            max-height: 625px;
            margin-top: 15px;
            overflow-y: auto;
            box-sizing: border-box;
        }

        .joborder-header {
            background: linear-gradient(135deg, #087830, #3c4142);
            color: white;
            font-weight: bold;
            padding: 12px;
            border-radius: 10px;
            font-size: 16px;
            margin-bottom: 15px;
            text-align: center;
        }

        .accordion-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 8px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .accordion-button {
            background: linear-gradient(135deg, #087830, #3c4142);
            color: white;
            font-weight: bold;
            border: none;
            padding: 15px;
            font-size: 14px;
            min-height: 60px;
            display: flex;
            align-items: center;
        }

        .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, #087830, #3c4142);
        }

        .accordion-body {
            background: #f8f9fa;
            padding: 15px;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
            display: inline-block;
        }

        .status-pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-in-progress {
            background: #bfdbfe;
            color: #1e40af;
        }

        .form-field {
            margin-bottom: 15px;
            text-align: left;
        }

        .form-field label {
            font-weight: bold;
            color: #163a37;
            margin-bottom: 8px;
            display: block;
            font-size: 14px;
        }

        .form-field .form-control {
            background: #fff;
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 12px;
            font-size: 16px; 
            color: #495057;
            width: 100%;
            box-sizing: border-box;
            min-height: 44px; 
        }

        .no-attachment {
            color: #6c757d;
            font-style: italic;
        }

        .attachment-btn {
            background: #198754;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .attachment-btn:hover {
            background: #146c43;
        }

        .accordion-item.highlighted {
            background-color: #e8f5e8;
            border-left: 4px solid #1f9158;
            transition: all 0.3s ease;
        }

        .accordion-item.highlighted .accordion-button {
            background: linear-gradient(90deg, #1f9158, #163a37);
        }

        .accordion-collapse {
            transition: all 0.3s ease;
        }

        .accordion-item:target {
            background-color: #e8f5e8;
            border-left: 4px solid #1f9158;
            animation: highlight 2s ease;
        }

        /* Attachment Modal Styles */
        .attachment-modal .modal-dialog {
            max-width: 100%;
            width: 1000px;
            max-height: 90vh;
        }

        .attachment-modal .modal-content {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .attachment-modal .modal-header {
            background: linear-gradient(135deg, #087830, #3c4142);
            color: white;
            border-bottom: none;
            padding: 15px 20px;
        }

        .attachment-modal .modal-title {
            font-weight: 600;
            font-size: 18px;
        }

        .attachment-modal .modal-body {
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f8f9fa;
            min-height: 400px;
            max-height: 70vh;
            overflow: hidden;
        }

        .attachment-modal .modal-footer {
            border-top: 1px solid #dee2e6;
            padding: 12px 20px;
            background: white;
        }

        .attachment-image {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 0;
        }

        .non-image-attachment {
            padding: 40px 20px;
            text-align: center;
            color: #6c757d;
            font-size: 16px;
        }

        .non-image-attachment i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #198754;
        }

        .download-btn {
            background: #198754;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: background-color 0.3s;
        }

        .download-btn:hover {
            background: #146c43;
            color: white;
        }

        @keyframes highlight {
            0% { 
                background-color: #e8f5e8;
                box-shadow: 0 0 10px rgba(31, 145, 88, 0.3);
            }
            100% { 
                background-color: #f8f9fa;
                box-shadow: none;
            }
        }

        .joborder-container::-webkit-scrollbar {
            width: 6px;
        }

        .joborder-container::-webkit-scrollbar-thumb {
            background-color: #1f9158;
            border-radius: 10px;
        }

        .joborder-container::-webkit-scrollbar-track {
            background-color: #f0f0f0;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .navbar {
                padding: 10px 12px;
                flex-wrap: wrap;
            }
            
            .navbar-left {
                display: flex;
                align-items: center;
                gap: 10px;
                flex: 1;
            }
            
            .navbar-toggler {
                display: flex;
                order: 2;
            }
            
            .navbar .links {
                display: none;
                width: 100%;
                flex-direction: column;
                gap: 8px;
                margin-top: 10px;
                order: 3;
                margin-left: 0;
            }
            
            .navbar .links.show {
                display: flex;
            }
            
            .navbar .links a {
                padding: 12px 15px;
                text-align: center;
                font-size: 15px;
                min-height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .logo {
                order: 1;
            }
            
            .dropdown {
                order: 2;
                margin-left: auto;
            }
            
            .joborder-container {
                padding: 10px;
                max-height: 1000px;
                max-width: 350px;
                margin-top: 15px;
            }
            
            .joborder-header {
                font-size: 15px;
                padding: 10px;
            }
            
            .accordion-button {
                padding: 12px;
                font-size: 13px;
                min-height: 55px;
            }
            
            .accordion-body {
                padding: 12px;
            }
            
            .accordion-body .row {
                margin-bottom: 12px;
                flex-direction: column;
            }

            .accordion-body .col-md-6 {
                width: 100%;
                margin-bottom: 12px;
            }
    
            .accordion-body .col-md-6:last-child {
                margin-bottom: 0;
            }
            
            .form-field {
                margin-bottom: 12px;
            }
            
            .form-field .form-control {
                font-size: 16px; 
            }
            
            .status-badge {
                font-size: 11px;
                padding: 5px 10px;
            }

            .attachment-modal .modal-dialog {
                max-width: 95%;
                margin: 10px auto;
            }

            .attachment-modal .modal-body {
                min-height: 300px;
                max-height: 60vh;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 8px 10px;
            }
            
            .navbar-left {
                gap: 8px;
            }
            
            .navbar-toggler {
                padding: 6px 8px;
                width: 40px;
                min-height: 40px;
            }
            
            .navbar .links a {
                font-size: 14px;
                padding: 10px 12px;
            }
            
            .dropdown-toggle {
                font-size: 13px;
                padding: 6px 10px;
            }
            
            .joborder-container {
                padding: 10px;
                max-height: 1000px;
                max-width: 350px;
                margin-top: 15px;
            }
            
            .accordion-button {
                padding: 10px;
                font-size: 12px;
            }
            
            .accordion-body {
                padding: 10px;
            }
        }

        @media (min-width: 481px) and (max-width: 768px) {
            .navbar {
                padding: 12px 15px;
            }
            
            .navbar .links a {
                font-size: 14px;
                padding: 8px 12px;
            }
            
            .joborder-container {
                padding: 10px;
                max-height: 1000px;
                max-width: 350px;
                margin-top: 15px;
            }
            
            .accordion-body .row {
                margin-bottom: 15px;
            }
        }

        /* Focus styles for accessibility */
        .navbar .links a:focus,
        .dropdown-toggle:focus,
        .attachment-btn:focus,
        .btn:focus,
        .navbar-toggler:focus {
            outline: 2px solid #087830;
            outline-offset: 2px;
        }

        /* Reduced motion for users who prefer it */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms;
                animation-iteration-count: 1;
                transition-duration: 0.01ms;
            }
            
            .accordion-item {
                transition: none;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="navbar-left">
        <div class="logo">
            <img src="../img/LSULogo.png" alt="LSU Logo">
        </div>

        <button class="navbar-toggler" type="button" id="navbarToggle" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div class="links" id="navbarLinks">
        <a href="userdb.php" class="<?= $activePage == 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home me-1"></i> Dashboard
        </a>
        <a href="userjoborders.php" class="<?= $activePage == 'joborders' ? 'active' : '' ?>">
            <i class="fas fa-list-ul me-1"></i> All Job Orders
        </a>
    </div>

    <div class="dropdown ms-auto">
        <button class="btn dropdown-toggle username-btn" aria-expanded="false" aria-haspopup="true">
            <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($name) ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                <i class="fas fa-key me-2"></i>Change Password
            </a></li>
            <li><a class="dropdown-item" href="user_archived.php">
                <i class="fas fa-archive me-2"></i>Archived Job Orders
            </a></li>
            <li><a class="dropdown-item" href="../index.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a></li>
        </ul>
    </div>
</div>

<div class="joborder-container">
    <div class="joborder-header">Your Submitted Job Orders</div>
    <div class="accordion" id="jobordersAccordion">
        <?php if ($jobordersResult && $jobordersResult->num_rows > 0): ?>
            <?php $index = 1; ?>
            <?php while ($row = $jobordersResult->fetch_assoc()): ?>
                <?php
                $status = $row['Status'] ?? 'Unknown';
                $statusClass = match($status) {
                    'In Progress' => 'status-in-progress',
                    'Pending' => 'status-pending',
                    default => 'bg-light text-dark'
                };
                $date = date("l, d M Y", strtotime($row['JobOrder_Date']));
                ?>
              
                <div class="accordion-item" id="joborder-<?= $row['JobOrderID'] ?>">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                data-bs-target="#joborder<?= $index ?>" aria-expanded="false" 
                                aria-controls="joborder<?= $index ?>">
                            <span class="d-flex justify-content-between w-100 align-items-center flex-wrap">
                                <span class="me-2" style="font-size: 13px;"><?= $date ?></span>
                                <span class="me-2" style="font-size: 20px;"><?= htmlspecialchars($row['JobOrder_Title']) ?></span>
                                <span class="badge <?= $statusClass ?> status-badge"><?= htmlspecialchars($status) ?></span>
                            </span>
                        </button>
                    </h2>
                    <div id="joborder<?= $index ?>" class="accordion-collapse collapse" data-bs-parent="#jobordersAccordion">
                        <div class="accordion-body">
                            
                            <div class="form-field">
                                <label>Job Order Title</label>
                                <div class="form-control"><?= htmlspecialchars($row['JobOrder_Title']) ?></div>
                            </div>
                            
                            
                            <div class="form-field">
                                <label>Description</label>
                                <div class="form-control"><?= htmlspecialchars($row['Description']) ?></div>
                            </div>

                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-field">
                                        <label>Room</label>
                                        <div class="form-control"><?= htmlspecialchars($row['Room']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-field">
                                        <label>Building</label>
                                        <div class="form-control">
                                            
                                            <?= !empty($row['building_name']) ? htmlspecialchars($row['building_name']) : 'Not specified' ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                           
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-field">
                                        <label>Service Type</label>
                                        <div class="form-control"><?= htmlspecialchars($row['Service_type']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-field">
                                        <label>Equipment / Facility</label>
                                        <div class="form-control">
                                            <?= !empty($row['EFname']) ? htmlspecialchars($row['EFname']) : 'Not specified' ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                           
                            <div class="form-field">
                                <label>Assigned To</label>
                                <div class="form-control"><?= !empty($row['Assigned_to']) ? htmlspecialchars($row['Assigned_to']) : 'Not assigned yet' ?></div>
                            </div>
                            
                       
                            <div class="form-field">
                                <label>Attachment</label>
                                <div class="form-control">
                                    <?php if (!empty($row['Attachment'])): ?>
                                        <?php 
                                        $attachment = htmlspecialchars($row['Attachment']);
                                        if (preg_match('/\.(jpg|jpeg|png|gif|bmp|webp)$/i', $attachment)): 
                                        ?>
                                            <button type="button" class="attachment-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#attachmentModal"
                                                    data-attachment-url="<?= $attachment ?>"
                                                    data-attachment-type="image">
                                                <i class="fas fa-image me-1"></i>View Attachment
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="attachment-btn" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#attachmentModal"
                                                    data-attachment-url="<?= $attachment ?>"
                                                    data-attachment-type="file">
                                                <i class="fas fa-file me-1"></i>View Attachment
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="no-attachment">No attachment</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php $index++; ?>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">You have not submitted any Job Orders yet.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Attachment Modal -->
<div class="modal fade attachment-modal" id="attachmentModal" tabindex="-1" aria-labelledby="attachmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attachmentModalLabel">Attachment Preview</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="attachmentModalBody">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <a href="#" id="downloadAttachment" class="download-btn" target="_blank">
                    <i class="fas fa-download me-1"></i> Download
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<script>
    // Mobile menu functionality
    document.addEventListener('DOMContentLoaded', function() {
        const navbarToggle = document.getElementById('navbarToggle');
        const navbarLinks = document.getElementById('navbarLinks');
        
        if (navbarToggle) {
            navbarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                navbarLinks.classList.toggle('show');
            });
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const navbar = document.querySelector('.navbar');
            if (!navbar.contains(event.target) && navbarLinks.classList.contains('show')) {
                navbarLinks.classList.remove('show');
            }
        });

        // Prevent body scroll when menu is open on mobile
        navbarToggle.addEventListener('click', function() {
            if (navbarLinks.classList.contains('show')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });

        // Attachment Modal Handler
        const attachmentModal = document.getElementById('attachmentModal');
        if (attachmentModal) {
            attachmentModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const attachmentUrl = button.getAttribute('data-attachment-url');
                const attachmentType = button.getAttribute('data-attachment-type');
                const modalBody = document.getElementById('attachmentModalBody');
                const downloadLink = document.getElementById('downloadAttachment');
                
                // Set download link
                downloadLink.href = attachmentUrl;
                
                // Clear previous content
                modalBody.innerHTML = '';
                
                if (attachmentType === 'image') {
                    // For images, show the image
                    const img = document.createElement('img');
                    img.src = attachmentUrl;
                    img.alt = 'Attachment Preview';
                    img.className = 'attachment-image';
                    img.onload = function() {
                        // Image loaded successfully
                    };
                    img.onerror = function() {
                        // If image fails to load, show error message
                        modalBody.innerHTML = `
                            <div class="non-image-attachment">
                                <i class="fas fa-exclamation-triangle"></i>
                                <p>Unable to load image</p>
                                <p class="small">The attachment may have been moved or deleted.</p>
                            </div>
                        `;
                    };
                    modalBody.appendChild(img);
                } else {
                    // For non-image files, show file icon and info
                    const fileName = attachmentUrl.split('/').pop();
                    modalBody.innerHTML = `
                        <div class="non-image-attachment">
                            <i class="fas fa-file"></i>
                            <p>File Attachment</p>
                            <p class="small">${fileName}</p>
                            <p class="small text-muted">This file type cannot be previewed in the browser.</p>
                        </div>
                    `;
                }
            });
        }

        // Handle both anchor navigation and open_joborder parameter
        function autoOpenJobOrder() {
            const urlParams = new URLSearchParams(window.location.search);
            const openJobOrderId = urlParams.get('open_joborder');
            
            if (openJobOrderId) {
                const targetElement = document.getElementById('joborder-' + openJobOrderId);
                
                if (targetElement) {
                    // Scroll to the element
                    setTimeout(() => {
                        targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        
                        // Add highlight effect
                        targetElement.classList.add('highlighted');
                        
                        // Remove highlight after 3 seconds
                        setTimeout(() => {
                            targetElement.classList.remove('highlighted');
                        }, 3000);
                    }, 300);
                    
                    // Auto-expand the accordion
                    const accordionButton = targetElement.querySelector('.accordion-button');
                    const accordionCollapse = targetElement.querySelector('.accordion-collapse');
                    
                    if (accordionButton && accordionCollapse) {
                        // Close all other accordions first
                        const allAccordions = document.querySelectorAll('.accordion-collapse');
                        allAccordions.forEach(acc => {
                            if (acc !== accordionCollapse) {
                                acc.classList.remove('show');
                                const btn = acc.previousElementSibling?.querySelector('.accordion-button');
                                if (btn) {
                                    btn.classList.add('collapsed');
                                    btn.setAttribute('aria-expanded', 'false');
                                }
                            }
                        });
                        
                        // Open the target accordion
                        setTimeout(() => {
                            accordionCollapse.classList.add('show');
                            accordionButton.classList.remove('collapsed');
                            accordionButton.setAttribute('aria-expanded', 'true');
                        }, 500);
                    }
                    
                    // Clean URL without removing history (remove open_joborder parameter)
                    const cleanUrl = window.location.pathname + window.location.search.replace(/[?&]open_joborder=[^&]*/, '').replace(/^&/, '?').replace(/[?&]$/, '');
                    const newUrl = cleanUrl === window.location.pathname ? cleanUrl : cleanUrl;
                    window.history.replaceState({}, document.title, newUrl);
                }
            }
            
            // Also handle regular anchor navigation
            if (window.location.hash) {
                const targetId = window.location.hash.substring(1);
                const targetElement = document.getElementById(targetId);
                
                if (targetElement) {
                    setTimeout(() => {
                        targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 300);
                    
                    const accordionButton = targetElement.querySelector('.accordion-button');
                    const accordionCollapse = targetElement.querySelector('.accordion-collapse');
                    
                    if (accordionButton && accordionCollapse) {
                        const allAccordions = document.querySelectorAll('.accordion-collapse');
                        allAccordions.forEach(acc => {
                            if (acc !== accordionCollapse) {
                                acc.classList.remove('show');
                            }
                        });
                        
                        setTimeout(() => {
                            accordionCollapse.classList.add('show');
                            accordionButton.classList.remove('collapsed');
                            accordionButton.setAttribute('aria-expanded', 'true');
                        }, 400);
                    }
                }
            }
        }

        // Run auto-open function
        autoOpenJobOrder();
    });

    // Handle back/forward browser navigation
    window.addEventListener('hashchange', function() {
        if (window.location.hash) {
            const targetId = window.location.hash.substring(1);
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                setTimeout(() => {
                    targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        }
    });
</script>

<!-- Include Change Password Modal -->
<?php include('../change_password_modal.php'); ?>
</body>
</html>