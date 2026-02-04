<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student details
$query = "SELECT * FROM students WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $_SESSION['student_id']);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get student statistics
$attendance_count = $db->query("SELECT COUNT(*) as total FROM attendance WHERE student_id = " . $_SESSION['student_id'] . " AND status = 'present'")->fetch();
$exam_count = $db->query("SELECT COUNT(*) as total FROM exam_requests WHERE student_id = " . $_SESSION['student_id'])->fetch();
$payment_count = $db->query("SELECT COUNT(*) as total FROM online_payments WHERE student_id = " . $_SESSION['student_id'] . " AND status = 'success'")->fetch();

// Get recent notices
$notices = $db->query("SELECT * FROM notices WHERE status = 'active' ORDER BY publish_date DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        :root {
            --student-primary: #00b09b;
            --student-secondary: #96c93d;
            --accent: #ff6b6b;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        .dashboard-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border-left: 4px solid var(--student-primary);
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
            border-color: var(--student-primary);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--student-primary), var(--student-secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin: 0 auto 15px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border-left: 4px solid var(--student-primary);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .notice-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #ffc107;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Student Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-3">
                <div class="text-center mb-4">
                    <h4>NSVT®-AEC</h4>
                    <p class="mb-0">Student Portal</p>
                </div>
                
                <nav class="nav flex-column">
                    <a href="student_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
                    <a href="student_profile.php"><i class="fas fa-user"></i> My Profile</a>
                    <a href="student_courses.php"><i class="fas fa-book"></i> My Courses</a>
                    <a href="student_attendance.php"><i class="fas fa-clipboard-list"></i> Attendance</a>
                    <a href="student_marks.php"><i class="fas fa-chart-bar"></i> Internal Marks</a>
                    <a href="student_exams.php"><i class="fas fa-file-alt"></i> Exams</a>
                    <a href="student_admit_card.php"><i class="fas fa-id-card"></i> Admit Card</a>
                    <a href="student_payments.php"><i class="fas fa-credit-card"></i> Payments</a>
                    <a href="student_notices.php"><i class="fas fa-bullhorn"></i> Notices</a>
                    <a href="student_events.php"><i class="fas fa-calendar"></i> Events</a>
                    <a href="student_messages.php"><i class="fas fa-envelope"></i> Messages</a>
                    <a href="student_change_password.php"><i class="fas fa-key"></i> Change Password</a>
                    <a href="logout.php" class="mt-4"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Student Dashboard</h3>
                    <div class="d-flex align-items-center">
                        <span class="me-3">Welcome, <?php echo $student['full_name']; ?></span>
                        <div class="dropdown">
                            <button class="btn btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-graduate"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="student_profile.php">My Profile</a></li>
                                <li><a class="dropdown-item" href="student_change_password.php">Change Password</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Student Info Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="feature-icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <h5><?php echo $student['full_name']; ?></h5>
                            <p class="text-muted mb-0"><?php echo $student['student_id']; ?></p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="feature-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <h5>Course</h5>
                            <p class="text-muted mb-0"><?php echo $student['course']; ?></p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="feature-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <h5><?php echo $attendance_count['total']; ?></h5>
                            <p class="text-muted mb-0">Attendance Days</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card">
                            <div class="feature-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <h5><?php echo $exam_count['total']; ?></h5>
                            <p class="text-muted mb-0">Exams Taken</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <a href="student_exams.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <h5>Take Exam</h5>
                                <p class="text-muted">Attempt your scheduled exams</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="student_admit_card.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <h5>Admit Card</h5>
                                <p class="text-muted">Download your admit card</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="student_marks.php" class="text-decoration-none">
                            <div class="feature-card">
                                <div class="feature-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <h5>View Marks</h5>
                                <p class="text-muted">Check your internal marks</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Notices -->
                    <div class="col-md-8">
                        <div class="card dashboard-card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-bullhorn"></i> Recent Notices</h5>
                            </div>
                            <div class="card-body">
                                <?php if(count($notices) > 0): ?>
                                    <?php foreach($notices as $notice): ?>
                                    <div class="notice-card">
                                        <h6><?php echo $notice['title']; ?></h6>
                                        <p class="mb-2"><?php echo substr($notice['content'], 0, 100); ?>...</p>
                                        <small class="text-muted">
                                            Published: <?php echo date('d-M-Y', strtotime($notice['publish_date'])); ?>
                                        </small>
                                        <a href="student_notices.php" class="btn btn-sm btn-outline-success float-end">Read More</a>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No notices available</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="col-md-4">
                        <div class="card dashboard-card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-link"></i> Quick Links</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="student_profile.php" class="btn btn-outline-success">My Profile</a>
                                    <a href="student_attendance.php" class="btn btn-outline-primary">Attendance</a>
                                    <a href="student_payments.php" class="btn btn-outline-warning">Fee Payment</a>
                                    <a href="student_messages.php" class="btn btn-outline-info">Messages</a>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Events -->
                        <div class="card dashboard-card mt-3">
                            <div class="card-header bg-warning text-white">
                                <h5 class="mb-0"><i class="fas fa-calendar"></i> Upcoming Events</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $upcoming_events = $db->query("SELECT * FROM news_events WHERE event_date >= CURDATE() AND status = 'active' ORDER BY event_date ASC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                <?php if(count($upcoming_events) > 0): ?>
                                    <?php foreach($upcoming_events as $event): ?>
                                    <div class="mb-3 pb-2 border-bottom">
                                        <h6 class="mb-1"><?php echo $event['title']; ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i> 
                                            <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                        </small>
                                        <?php if($event['venue']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo $event['venue']; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">No upcoming events</p>
                                <?php endif; ?>
                                <a href="student_events.php" class="btn btn-sm btn-outline-warning w-100">View All Events</a>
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