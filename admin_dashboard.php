<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get admin details
$query = "SELECT * FROM admins WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['admin_id']);
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// Get counts for dashboard
$student_count = $db->query("SELECT COUNT(*) as total FROM students")->fetch();
$course_count = $db->query("SELECT COUNT(*) as total FROM courses")->fetch();
$payment_count = $db->query("SELECT COUNT(*) as total FROM online_payments")->fetch();
$exam_count = $db->query("SELECT COUNT(*) as total FROM exam_requests")->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NSVT®-AEC Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e54c8;
            --secondary: #8f94fb;
            --accent: #ff6b6b;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        .sidebar {
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
            color: white;
            min-height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 15px;
            border-radius: 5px;
            margin: 5px 0;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            border-left: 3px solid white;
        }
        .dashboard-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border-left: 4px solid var(--primary);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .feature-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            text-align: center;
            height: 100%;
            border: 1px solid #e9ecef;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: var(--primary);
        }
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin: 0 auto 15px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-3">
                <div class="text-center mb-4">
                    <h4>NSVT®-AEC</h4>
                    <p class="mb-0">Admin Panel</p>
                </div>
                
                <nav class="nav flex-column">
                    <a href="admin_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
                    <a href="registered_students.php"><i class="fas fa-users"></i> Registered Students</a>
                    <a href="internal_marks.php"><i class="fas fa-chart-bar"></i> Internal Marks</a>
                    <a href="send_exam_request.php"><i class="fas fa-paper-plane"></i> Send Exam Request</a>
                    <a href="dispatched_items.php"><i class="fas fa-shipping-fast"></i> Dispatched Items</a>
                    <a href="online_payments.php"><i class="fas fa-credit-card"></i> Online Payments</a>
                    <a href="ledger.php"><i class="fas fa-book"></i> Ledger</a>
                    <a href="id_card.php"><i class="fas fa-id-card"></i> ID-Card</a>
                    <a href="course_details.php"><i class="fas fa-book"></i> Course Details</a>
                    <a href="notice.php"><i class="fas fa-bullhorn"></i> Notice</a>
                    <a href="news_events.php"><i class="fas fa-calendar"></i> News & Events</a>
                    <a href="attendance_sheet.php"><i class="fas fa-clipboard-list"></i> Attendance Sheet</a>
                    <a href="download_admit_card.php"><i class="fas fa-download"></i> Download Admit Card</a>
                    <a href="change_password.php"><i class="fas fa-key"></i> Change Password</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Dashboard</h3>
                    <div class="d-flex align-items-center">
                        <span class="me-3">Welcome, <?php echo $admin['username']; ?></span>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="change_password.php">Change Password</a></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card dashboard-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5><?php echo $student_count['total']; ?></h5>
                                        <p class="mb-0">Students</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card dashboard-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5><?php echo $course_count['total']; ?></h5>
                                        <p class="mb-0">Courses</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-book fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card dashboard-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5><?php echo $exam_count['total']; ?></h5>
                                        <p class="mb-0">Exam Requests</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-paper-plane fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card dashboard-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5><?php echo $payment_count['total']; ?></h5>
                                        <p class="mb-0">Payments</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-credit-card fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feature Cards Grid -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <a href="my_profile.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <h5>My Profile</h5>
                                <p class="text-muted">View and update your profile information</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="registered_students.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <h5>Registered Students</h5>
                                <p class="text-muted">Manage student registrations and details</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="id_card.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <h5>I-Card</h5>
                                <p class="text-muted">Generate and manage ID cards</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <a href="dispatched_items.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-shipping-fast"></i>
                                </div>
                                <h5>Dispatched Items</h5>
                                <p class="text-muted">Track dispatched items and materials</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="course_details.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <h5>Course Details</h5>
                                <p class="text-muted">Manage course information and curriculum</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="send_exam_request.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-paper-plane"></i>
                                </div>
                                <h5>Send Exam Request</h5>
                                <p class="text-muted">Create and send exam requests to students</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <a href="attendance_sheet.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <h5>Attendance Sheet</h5>
                                <p class="text-muted">View and manage student attendance</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="download_admit_card.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-download"></i>
                                </div>
                                <h5>Download Admit Card</h5>
                                <p class="text-muted">Generate and download admit cards</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="internal_marks.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <h5>Internal Marks</h5>
                                <p class="text-muted">Manage and view internal assessment marks</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <a href="news_events.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-calendar"></i>
                                </div>
                                <h5>News & Events</h5>
                                <p class="text-muted">Manage news and event announcements</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="online_payments.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <h5>Online Payment</h5>
                                <p class="text-muted">View and manage online payments</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="ledger.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <h5>Ledger</h5>
                                <p class="text-muted">View financial ledger and transactions</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Admin Profile Section -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card dashboard-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Admin Profile</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Username:</strong> <?php echo $admin['username']; ?></p>
                                        <p><strong>Email:</strong> <?php echo $admin['email']; ?></p>
                                        <p><strong>Mobile:</strong> <?php echo $admin['mobile']; ?></p>
                                        <p><strong>Member Since:</strong> <?php echo date('d-M-Y', strtotime($admin['member_since'])); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Institute:</strong> <?php echo $admin['institute_name']; ?></p>
                                        <p><strong>Plan:</strong> <span class="badge bg-success"><?php echo $admin['plan']; ?></span></p>
                                        <p><strong>Login Status:</strong> <span class="badge bg-<?php echo $admin['login_status'] == 'enabled' ? 'success' : 'danger'; ?>"><?php echo ucfirst($admin['login_status']); ?></span></p>
                                        <p><strong>User IP:</strong> <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                                    </div>
                                </div>
                                <p class="mt-3"><strong>Address:</strong> <?php echo $admin['address']; ?>, <?php echo $admin['state']; ?> - <?php echo $admin['pincode']; ?></p>
                                
                                <div class="mt-3">
                                    <a href="change_password.php" class="btn btn-outline-primary">
                                        <i class="fas fa-key"></i> Change Password
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card dashboard-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="registered_students.php?action=add" class="btn btn-outline-primary">Add New Student</a>
                                    <a href="send_exam_request.php" class="btn btn-outline-success">Create Exam</a>
                                    <a href="course_details.php" class="btn btn-outline-warning">Manage Courses</a>
                                    <a href="id_card.php" class="btn btn-outline-info">Generate ID Cards</a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card dashboard-card mt-3">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">System Info</h5>
                            </div>
                            <div class="card-body">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> 
                                    Portal Developed & Managed by NY Enterprise
                                    <br>
                                    <i class="fas fa-copyright"></i> 2025 © NSVT
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>