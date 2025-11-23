<?php 
session_start();
include("../config.php");

if (!isset($_SESSION['username'])) {
    header("Location: admin_login.php");
    exit();
}
$username = $_SESSION['username'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : $username;
$activePage = "dashboard";

// Total job order (excluding Completed and Cancelled)
$totalQuery = "SELECT COUNT(*) AS total FROM joborders WHERE Status NOT IN ('Completed', 'Cancelled')";
$totalResult = mysqli_query($conn, $totalQuery);
$totalRow = mysqli_fetch_assoc($totalResult);
$total = $totalRow['total'] ?? 0;

// Pending joborders
$pendingQuery = "SELECT COUNT(*) AS pending FROM joborders WHERE Status = 'Pending'";
$pendingResult = mysqli_query($conn, $pendingQuery);
$pendingRow = mysqli_fetch_assoc($pendingResult);
$pending = $pendingRow['pending'] ?? 0;

// In Progress joborders
$inProgressQuery = "SELECT COUNT(*) AS inProgress FROM joborders WHERE Status = 'In Progress'";
$inProgressResult = mysqli_query($conn, $inProgressQuery);
$inProgressRow = mysqli_fetch_assoc($inProgressResult);
$inProgress = $inProgressRow['inProgress'] ?? 0;

// Completed joborders (NEW CARD)
$completedQuery = "SELECT COUNT(*) AS completed FROM joborders WHERE Status = 'Completed'";
$completedResult = mysqli_query($conn, $completedQuery);
$completedRow = mysqli_fetch_assoc($completedResult);
$completed = $completedRow['completed'] ?? 0;

// Recent joborders (excluding Completed and Cancelled) - Changed LIMIT to 4
$recentJobOrdersQuery = "
    SELECT 
        c.JobOrderID, 
        c.JobOrder_Title, 
        c.Room, 
        c.Service_type, 
        c.JobOrder_Date,
        c.Status, 
        a.Name AS ReportedBy
    FROM joborders c
    LEFT JOIN accounts a ON c.AccountID = a.AccountID
    WHERE c.Status NOT IN ('Completed', 'Cancelled')
    ORDER BY c.JobOrderID DESC
    LIMIT 4
";
$recentResult = mysqli_query($conn, $recentJobOrdersQuery);

// Fetch announcements
$today = date('Y-m-d');
$announcementsQuery = "
    SELECT Title, Content, Created_At 
    FROM announcements 
    WHERE end_date > '$today' OR end_date IS NULL
    ORDER BY Created_At DESC
";
$announcementsResult = mysqli_query($conn, $announcementsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- Google Fonts Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            background: #f9fafb;
            overflow-x: hidden;
        }

        /* Navbar styling */
        .navbar {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #087830, #3c4142);
            padding: 12px 15px;
            color: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
            position: relative;
            width: 100%;
            box-sizing: border-box;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            margin-right: 15px; 
        }

        .logo img {
            height: 35px; 
            width: auto; 
            object-fit: contain;
        }

        /* Navbar links */
        .navbar .links {
            display: flex;
            gap: 12px;
            margin-right: auto;
        }

        .navbar .links a {
            color: white; 
            text-decoration: none;
            font-weight: bold; 
            font-size: 14px;
            padding: 8px 12px; 
            border-radius: 5px;
            transition: all 0.3s ease;
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .navbar .links a.active {
            background: #4ba06f;
            border: 1px solid #07491f;
            box-shadow: 0 4px 6px rgba(0,0,0,0.4);
            color: white;
        }

        .navbar .links a:hover {
            background: #107040;
            color: white;
        }

        .navbar .links a i {
            margin-right: 5px;
        }

        .dropdown {
            position: relative;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: linear-gradient(135deg, #087830, #3c4142);
            min-width: 180px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            border-radius: 5px;
            overflow: hidden;
            z-index: 10;
        }

        .dropdown:hover .dropdown-menu {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 16px;
            text-decoration: none;
            color: white;
            font-size: 14px;
        }

        .dropdown .username-btn {
            color: white;
            background: none;
            border: none;
            font-weight: bold;
            font-size: 16px;
        }

        .dropdown .username-btn:hover,
        .dropdown .username-btn:focus {
            color: white;
            background: none;
            border: none;
        }

        .container {
            padding: 30px 40px;
            gap: 25px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .top-dashboard-grid {
        display: grid;
        grid-template-columns: 2fr 1fr; 
        gap: 25px;
        margin-bottom: 0;
        align-items: start;
        min-height: calc(100vh - 150px);
        }

        .announcements-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            height: 600px;
            max-height: 516px;
            max-width: 400px; 
            margin-left: auto; 
        }

        .announcement-item {
            background: #f9fafb;
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 12px;
            text-align: left;
            font-size: 13px;
            border-left: 3px solid #1f9158;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            word-wrap: break-word; 
            overflow-wrap: break-word; 
        }

        /* para di mulapas */
        .announcement-item div {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        @media (max-width: 1200px) {
            .top-dashboard-grid {
                grid-template-columns: 1fr; 
            }
            
            .announcements-panel {
                max-width: 100%; 
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .top-dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .announcements-panel {
                max-width: 100%;
                margin-left: 0;
            }
        }
        /* to stack cards and the table in the first grid column */
        .left-panel-stack {
            display: flex;
            flex-direction: column;
            gap: 25px;
            height: 100%;
        }

        .status-cards-wrapper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .dashboard-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
            text-align: left;
            min-height: 100px;
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .card-icon {
            font-size: 20px;
            opacity: 0.7;
            margin-bottom: 8px;
        }

        .card-value {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }

        .card-label {
            font-size: 14px;
            font-weight: 500;
            color: #6b7280;
            margin-top: 4px;
        }

        /* --- Card Colors --- */
        .card-total {
            background-color: #e0f2fe;
            color: #0369a1;
        }
        .card-total .card-icon {
            color: #38bdf8;
        }

        .card-pending {
            background-color: #fffbeb;
            color: #b45309;
        }
        .card-pending .card-icon {
            color: #f59e0b;
        }

        .card-inprogress {
            background-color: #ecfdf5;
            color: #047857;
        }
        .card-inprogress .card-icon {
            color: #10b981;
        }
        
        .card-completed {
            background-color: #f0fdf4; 
            color: #166534; 
        }
        .card-completed .card-icon {
            color: #4ade80; 
        }

        /* Announcements panel */
        .announcements-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            height: 600px;
            max-height: 516px;     /* Keep this */
        }


        .announcements-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-shrink: 0;
        }

        .announcements-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: #1f9158;
            margin: 0;
        }

        .add-btn {
            background-color: #1f9158;
            border: none;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s ease;
        }

        .add-btn:hover {
            background-color: #107040;
            transform: scale(1.1);
        }

        /* ANNOUNCEMENT LIST STYLING - SHORTER FIXED HEIGHT */
        #announcementsContainer {
            flex: 1;
            overflow-y: auto;
            scroll-behavior: smooth;
            min-height: 300px;  /* Increase this */
            max-height: 400px;  /* Increase this */
        }

        #announcementsContainer::-webkit-scrollbar {
            width: 6px;
        }

        #announcementsContainer::-webkit-scrollbar-thumb {
            background-color: #1f9158;
            border-radius: 10px;
        }

        #announcementsContainer::-webkit-scrollbar-track {
            background-color: #f0f0f0;
        }
        
        .announcement-item {
            background: #f9fafb;
            border-radius: 8px;
            padding: 12px 15px;
            margin-bottom: 12px;
            text-align: left;
            font-size: 13px;
            border-left: 3px solid #1f9158;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        /* Recent Job Order Panel E */
        .recent-joborders-panel {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            /* i removdflex: 1 and min-height to prevent blank space */
        }

        .recent-joborders-panel h4 {
            margin-bottom: 15px;
            font-weight: 700;
            color: #374151;
            font-size: 18px;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }

        .table {
            width: 100%;
            margin-bottom: 0;
        }

        .table thead {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: 600;
            font-size: 13px;
        }

        .table thead th,
        .table tbody td {
            padding: 8px 10px;
            font-size: 12px;
            vertical-align: middle;
        }

        .table tbody tr {
            height: 40px; /* Consistent row height */
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .table tbody tr {
    height: 40px;
        }

        .table tbody tr:last-child {
            border-bottom: 2px solid #1f9158; /* Thicker border on last row */
        }

        /* REMOVED the fixed height constraints that caused blank space */
        
        /* Custom Status Badge Styles */
        .status-badge {
            padding: 4px 8px;
            font-size: 11px;
            border-radius: 6px;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-pending {
            background-color: #fffbeb; 
            color: #b45309; 
            border: 1px solid #f59e0b;
        }

        .status-in-progress {
            background-color: #ecfdf5; 
            color: #047857; 
            border: 1px solid #10b981;
        }

        .status-completed {
            background-color: #d1fae5; 
            color: #065f46;
            border: 1px solid #34d399;
        }
        
        .status-cancelled {
            background-color: #fce7f3; 
            color: #be185d;
            border: 1px solid #f472b6;
        }

        /* "View All Job Order" button */
        .view-all-btn {
            background-color: #275850;
            color: white;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            padding: 8px 20px;
            font-size: 14px;
            transition: 0.3s ease-in-out;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.1);
            margin-top: 15px;
        }

        .view-all-btn:hover {
             background-color: #1b413c; 
             color: #ffefa7ff;
             box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        /* Column width adjustments for compact table */
        .table th:nth-child(1), .table td:nth-child(1) { width: 60px; } /* ID */
        .table th:nth-child(2), .table td:nth-child(2) { width: 180px; } /* Title */
        .table th:nth-child(3), .table td:nth-child(3) { width: 80px; } /* Room */
        .table th:nth-child(4), .table td:nth-child(4) { width: 120px; } /* Service Type */
        .table th:nth-child(5), .table td:nth-child(5) { width: 100px; } /* Date */
        .table th:nth-child(6), .table td:nth-child(6) { width: 100px; } /* Status */

        /* Text truncation for long content */
        .table td:nth-child(2),
        .table td:nth-child(4),
        .table td:nth-child(7) {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        @media (max-width: 1200px) {
            .container {
                padding: 25px 30px;
            }
            
            .status-cards-wrapper {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
        }

        @media (max-width: 768px) {
            .top-dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .status-cards-wrapper {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .container {
                padding: 20px;
            }
            
            .dashboard-card {
                padding: 15px;
                min-height: 90px;
            }
            
            .card-value {
                font-size: 28px;
            }
            
            .announcements-panel {
                min-height: 300px;
            }
            
            #announcementsContainer {
                min-height: 200px;
                max-height: 200px;
            }
        }

        @media (max-width: 480px) {
            .status-cards-wrapper {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 15px;
            }
            
            .dashboard-card {
                padding: 12px;
                min-height: 80px;
            }
            
            .card-value {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <img src="../img/LSULogo.png" alt="LSU Logo">
        </div>

        <div class="links">
            <a href="admindb.php" class="<?php echo ($activePage == 'dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-home me-1"></i> Dashboard
            </a>
            <a href="adminannouncement.php" class="<?php echo ($activePage == 'announcements') ? 'active' : ''; ?>">
                <i class="fas fa-bullhorn"></i> Announcements
            </a>
            <a href="adminjoborders.php" class="<?php echo ($activePage == 'joborders') ? 'active' : ''; ?>">
                <i class="fas fa-list-ul me-1"></i> Job Orders
            </a>
            <a href="adminfeedback.php" class="<?php echo ($activePage == 'feedback') ? 'active' : ''; ?>">
                <i class="fas fa-comment-alt"></i> Feedback
            </a>
            <a href="adminreports.php" class="<?php echo ($activePage == 'reports') ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="system_data.php" class="<?php echo ($activePage == 'system_data') ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> System Data
            </a>
        </div>

        <!-- User dropdown -->
        <div class="dropdown ms-auto">
            <button class="btn dropdown-toggle username-btn" aria-expanded="false" aria-haspopup="true">
                <i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($name) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="fas fa-key me-2"></i>Change Password
                </a></li>
                <li><a class="dropdown-item" href="../index.php">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a></li>
            </ul>
        </div>
    </div>

    <!-- Include Change Password Modal -->
    <?php include('../change_password_modal.php'); ?>

    <div class="container">
        <div class="top-dashboard-grid">
            
            <div class="left-panel-stack">
                <div class="status-cards-wrapper">
                    <div class="dashboard-card card-total">
                        <div class="card-icon"><i class="fas fa-boxes"></i></div>
                        <h1 class="card-value"><?php echo $total; ?></h1>
                        <p class="card-label">Active Job Orders</p>
                    </div>

                    <div class="dashboard-card card-pending">
                        <div class="card-icon"><i class="fas fa-clock"></i></div>
                        <h1 class="card-value"><?php echo $pending; ?></h1>
                        <p class="card-label">Pending</p>
                    </div>

                    <div class="dashboard-card card-inprogress">
                        <div class="card-icon"><i class="fas fa-tasks"></i></div>
                        <h1 class="card-value"><?php echo $inProgress; ?></h1>
                        <p class="card-label">In Progress</p>
                    </div>

                    <div class="dashboard-card card-completed">
                        <div class="card-icon"><i class="fas fa-check-double"></i></div>
                        <h1 class="card-value"><?php echo $completed; ?></h1>
                        <p class="card-label">Completed</p>
                    </div>
                </div>

                <!-- Recent Job Order-->
                <div class="recent-joborders-panel">
                    <h4>Recent Active Job Order</h4>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Room</th>
                                    <th>Service Type</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php
                                if ($recentResult && mysqli_num_rows($recentResult) > 0) {
                                    while ($row = mysqli_fetch_assoc($recentResult)) {
                                        
                                        // Logic for status badge class
                                        $statusClass = '';
                                        switch ($row['Status']) {
                                            case 'Pending':
                                                $statusClass = 'status-pending';
                                                break;
                                            case 'In Progress':
                                                $statusClass = 'status-in-progress';
                                                break;
                                            case 'Completed':
                                                $statusClass = 'status-completed';
                                                break;
                                            case 'Cancelled':
                                                $statusClass = 'status-cancelled';
                                                break;
                                            default:
                                                $statusClass = 'status-badge bg-secondary';
                                                break;
                                        }

                                        echo "<tr>
                                            <td>{$row['JobOrderID']}</td>
                                            <td title='" . htmlspecialchars($row['JobOrder_Title']) . "'>" . 
                                                htmlspecialchars($row['JobOrder_Title']) . "</td>
                                            <td>" . htmlspecialchars($row['Room']) . "</td>
                                            <td title='" . htmlspecialchars($row['Service_type']) . "'>" . 
                                                htmlspecialchars($row['Service_type']) . "</td>
                                            <td>" . htmlspecialchars(date('M d, Y', strtotime($row['JobOrder_Date']))) . "</td>
                                            <td><span class='status-badge {$statusClass}'>" . htmlspecialchars($row['Status']) . "</span></td>

                                        </tr>";
                                    }
                                } else {
                                    // noxtra blank space
                                    echo '<tr><td colspan="7" class="text-center text-muted py-3">No recent Job Orders found.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="text-center">
                        <a href="adminjoborders.php" class="btn view-all-btn">
                            View All Job Order
                        </a>
                    </div>
                </div>
            </div>

            <!-- Announcements ) -->
            <div class="announcements-panel">
                <div class="announcements-header">
                    <h3>Announcements</h3>
                    <button 
                        class="add-btn" 
                        title="Add Announcement" 
                        onclick="window.location.href='adminannouncement.php'">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>

                <div id="announcementsContainer">
                    <?php
                    if ($announcementsResult && mysqli_num_rows($announcementsResult) > 0) {
                        while ($a = mysqli_fetch_assoc($announcementsResult)) {
                            echo '<div class="announcement-item">';
                            echo '<div class="fw-bold" style="color:#275850;">' . htmlspecialchars($a['Title']) . '</div>';
                            echo '<div class="text-muted small mb-1" style="font-size:11px;">' .
                                (isset($a['Created_At']) ? date("F d, Y", strtotime($a['Created_At'])) : '') .
                                '</div>';
                            echo '<div style="color:#374151;">' . nl2br(htmlspecialchars($a['Content'])) . '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="announcement-item text-muted">No announcements yet.</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>
</html>