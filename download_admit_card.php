<?php
// ALWAYS start with this
require_once 'config/session.php';

if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle certificate generation
if($_POST && isset($_POST['generate_certificate'])) {
    $student_id = $_POST['student_id'];
    $exam_id = $_POST['exam_id'];
    $grade = $_POST['grade'];
    $percentage = $_POST['percentage'];
    $duration = $_POST['duration'];
    $center_name = $_POST['center_name'];
    $marks_obtained = $_POST['marks_obtained'];
    $total_marks = $_POST['total_marks'];
    
    // Check if certificate already exists
    $check_query = "SELECT id FROM certificates WHERE student_id = :student_id AND exam_id = :exam_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':student_id' => $student_id, ':exam_id' => $exam_id]);
    
    if($check_stmt->rowCount() > 0) {
        $_SESSION['error'] = "Certificate already generated for this student!";
    } else {
        // Generate certificate
        $query = "INSERT INTO certificates (student_id, exam_id, grade, percentage, duration, center_name, marks_obtained, total_marks, issue_date) 
                  VALUES (:student_id, :exam_id, :grade, :percentage, :duration, :center_name, :marks_obtained, :total_marks, NOW())";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([
            ':student_id' => $student_id,
            ':exam_id' => $exam_id,
            ':grade' => $grade,
            ':percentage' => $percentage,
            ':duration' => $duration,
            ':center_name' => $center_name,
            ':marks_obtained' => $marks_obtained,
            ':total_marks' => $total_marks
        ])) {
            $_SESSION['success'] = "Certificate generated successfully!";
        } else {
            $_SESSION['error'] = "Failed to generate certificate!";
        }
    }
    
    header("Location: download_certificate.php");
    exit();
}

// Handle download status update
if(isset($_GET['download_id'])) {
    $id = $_GET['download_id'];
    
    $query = "UPDATE certificates SET status = 'downloaded', download_date = NOW() WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        // Return JSON response for AJAX calls
        if(isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit();
        }
        $_SESSION['success'] = "Certificate downloaded successfully!";
    } else {
        if(isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
            exit();
        }
        $_SESSION['error'] = "Failed to update download status!";
    }
    header("Location: download_certificate.php");
    exit();
}

// Get certificates
$query = "SELECT c.*, s.full_name, s.student_id, s.course, s.phone, er.exam_date 
          FROM certificates c 
          JOIN students s ON c.student_id = s.id 
          JOIN exam_requests er ON c.exam_id = er.id 
          ORDER BY c.issue_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Check what's in the students table
echo "<!-- Debug: Checking students table -->";
$debug_students = $db->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
echo "<!-- Students count: " . count($debug_students) . " -->";
foreach($debug_students as $debug) {
    echo "<!-- Student: " . $debug['student_id'] . " - " . $debug['full_name'] . " -->";
}

// Get ALL students for dropdown (not just those with completed exams)
try {
    $students_query = "SELECT s.*, c.course_name, c.duration as course_duration 
                       FROM students s 
                       LEFT JOIN courses c ON s.course = c.course_name 
                       ORDER BY s.full_name";
    $students = $db->query($students_query)->fetchAll(PDO::FETCH_ASSOC);
    
    // If no students found with courses, try without course join
    if(empty($students)) {
        $students_query = "SELECT * FROM students ORDER BY full_name";
        $students = $db->query($students_query)->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    // If there's an error with the query, just get students
    $students_query = "SELECT * FROM students ORDER BY full_name";
    $students = $db->query($students_query)->fetchAll(PDO::FETCH_ASSOC);
}

// Debug: Check what students we found
echo "<!-- Students for dropdown count: " . count($students) . " -->";

// Helper functions
function getGradeColor($grade) {
    switch ($grade) {
        case 'A+': return 'success';
        case 'A': return 'primary';
        case 'B': return 'info';
        case 'C': return 'warning';
        case 'D': return 'secondary';
        default: return 'danger';
    }
}

function calculateGrade($percentage) {
    if ($percentage >= 85) return 'A+';
    if ($percentage >= 75) return 'A';
    if ($percentage >= 65) return 'B';
    if ($percentage >= 55) return 'C';
    if ($percentage >= 50) return 'D';
    return 'F';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Certificate - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <style>
        :root {
            --primary: #4e54c8;
            --secondary: #8f94fb;
            --accent: #ff6b6b;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
            color: white;
            height: 100vh;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            z-index: 1000;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
        }

        .sidebar-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            background: rgba(0,0,0,0.1);
            flex-shrink: 0;
        }

        .sidebar-header h4 {
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 1.4rem;
        }

        .sidebar-header p {
            opacity: 0.9;
            margin-bottom: 0;
            font-size: 0.9rem;
        }

        .sidebar-menu {
            padding: 20px 0;
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-menu a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 25px;
            margin: 5px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.15);
            border-left: 4px solid white;
            transform: translateX(5px);
        }

        .sidebar-menu i {
            width: 25px;
            text-align: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .menu-text {
            flex: 1;
        }

        /* Custom scrollbar for sidebar */
        .sidebar-menu::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* Firefox scrollbar */
        .sidebar-menu {
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.3) rgba(255,255,255,0.1);
        }

        /* Responsive design */
        @media (max-width: 991.98px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar .menu-text {
                display: none;
            }
            
            .sidebar-header h4,
            .sidebar-header p {
                display: none;
            }
            
            .sidebar-header {
                padding: 20px 10px;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px 10px;
                margin: 5px 10px;
            }
            
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.2rem;
                width: auto;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 767.98px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }
            
            .sidebar-menu {
                overflow-y: visible;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar .menu-text {
                display: flex;
            }
            
            .sidebar-header h4,
            .sidebar-header p {
                display: block;
            }
        }

        .action-buttons {
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .status-badge {
            min-width: 120px;
            display: inline-block;
            text-align: center;
        }

        /* Certificate Styles - Matching your uploaded design */
        .certificate {
            border: 3px solid #8B4513;
            border-radius: 15px;
            padding: 30px;
            background: linear-gradient(135deg, #f9f3e9, #e8dfca);
            color: #333;
            width: 800px;
            margin: 20px auto;
            font-family: 'Times New Roman', serif;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            min-height: 600px;
        }

        .certificate::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 2px solid #8B4513;
            border-radius: 10px;
            pointer-events: none;
        }

        .certificate-header {
            text-align: center;
            border-bottom: 3px double #8B4513;
            padding-bottom: 20px;
            margin-bottom: 30px;
            position: relative;
        }

        .certificate-header h1 {
            font-size: 2.5rem;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .certificate-header h2 {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .certificate-header .subtitle {
            font-size: 1rem;
            color: #7f8c8d;
            font-style: italic;
        }

        .certificate-body {
            text-align: center;
            padding: 30px 0;
        }

        .certificate-text {
            font-size: 1.3rem;
            line-height: 2;
            margin-bottom: 30px;
            text-align: center;
        }

        .student-name {
            font-size: 2rem;
            font-weight: bold;
            color: #8B4513;
            text-decoration: underline;
            margin: 20px 0;
            text-transform: uppercase;
        }

        .course-details {
            font-size: 1.4rem;
            margin: 25px 0;
            line-height: 1.6;
        }

        .marks-info {
            font-size: 1.2rem;
            margin: 20px 0;
            padding: 15px;
            background: rgba(139, 69, 19, 0.1);
            border-radius: 8px;
            border: 1px solid #8B4513;
        }

        .certificate-footer {
            border-top: 2px solid #8B4513;
            padding-top: 20px;
            margin-top: 30px;
            text-align: center;
        }

        .grade-legend {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 15px;
            font-style: italic;
        }

        .contact-info {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 10px;
        }

        .examiner-signature {
            margin-top: 40px;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 0 auto;
            padding-top: 5px;
        }

        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            #printable-certificate,
            #printable-certificate * {
                visibility: visible;
            }
            #printable-certificate {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none;
                box-shadow: none;
                margin: 0;
                padding: 20px;
                background: white !important;
            }
            .no-print {
                display: none !important;
            }
        }

        /* Hidden template for dynamic generation */
        #certificate-template {
            display: none;
        }

        .auto-calculate {
            background-color: #e9ecef;
        }

        .debug-info {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 0.9rem;
        }
     </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Download Certificate</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateCertificateModal">
                        <i class="fas fa-plus"></i> Generate Certificate
                    </button>
                </div>

                <!-- Debug Information -->
                <?php if(count($students) > 0): ?>
                    <div class="debug-info alert alert-info">
                        <strong>Debug Info:</strong> Found <?php echo count($students); ?> student(s) in database.
                    </div>
                <?php else: ?>
                    <div class="debug-info alert alert-warning">
                        <strong>Debug Info:</strong> No students found in database. Please check your students table.
                    </div>
                <?php endif; ?>

                <!-- Display Messages -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Generated Certificates</h5>
                        <span class="badge bg-light text-dark">
                            Total: <?php echo count($certificates); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if(count($certificates) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Marks</th>
                                            <th>Grade</th>
                                            <th>Percentage</th>
                                            <th>Issue Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($certificates as $cert): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cert['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($cert['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($cert['course']); ?></td>
                                            <td>
                                                <?php if(isset($cert['marks_obtained']) && isset($cert['total_marks'])): ?>
                                                    <?php echo $cert['marks_obtained']; ?>/<?php echo $cert['total_marks']; ?>
                                                <?php else: ?>
                                                    N/A
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo getGradeColor($cert['grade']); ?>">
                                                    <?php echo htmlspecialchars($cert['grade']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo number_format($cert['percentage'], 2); ?>%</td>
                                            <td><?php echo date('d-M-Y', strtotime($cert['issue_date'])); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php echo $cert['status'] == 'downloaded' ? 'success' : 'warning'; ?>">
                                                    <?php echo ucfirst($cert['status']); ?>
                                                    <?php if($cert['status'] == 'downloaded' && $cert['download_date']): ?>
                                                        <br>
                                                        <small><?php echo date('d-M-Y', strtotime($cert['download_date'])); ?></small>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-primary" onclick="downloadCertificate(<?php echo $cert['id']; ?>)">
                                                    <i class="fas fa-download"></i> Download
                                                </button>
                                                <button class="btn btn-sm btn-info" onclick="printCertificate(<?php echo $cert['id']; ?>)">
                                                    <i class="fas fa-print"></i> Print
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-certificate fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Certificates Generated</h4>
                                <p class="text-muted">Generate your first certificate to get started.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateCertificateModal">
                                    <i class="fas fa-plus"></i> Generate First Certificate
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Certificate Template -->
    <div id="certificate-template" style="display: none;">
        <div class="certificate">
            <div class="certificate-header">
                <h1>H & B</h1>
                <h2>COMPUTER EDUCATION</h2>
                <div class="subtitle">
                    Joint Venture With NSVT. Govt. Of India, NCT - New Delhi Reg. No. 1990/4/311<br>
                    Govt. of Gujarat Reg. No. GUJ/1755 & F/1703<br>
                    An Autonomous Body for National Vocational Skill Development Mission
                </div>
            </div>
            
            <div class="certificate-body">
                <h3 style="font-size: 2rem; margin-bottom: 30px; color: #8B4513;">Certificate</h3>
                
                <div class="certificate-text">
                    This is to certify that Mr/Mrs/Miss <span class="student-name" id="cert-student-name">Student Name</span><br>
                    With his/her Roll No. <strong id="cert-student-id">STU001</strong> having successfully passed the examination for<br>
                    NSVT <strong id="cert-course">Course Name</strong> at <strong id="cert-center">Center Name</strong> with duration of <strong id="cert-duration">6 Months</strong>.<br>
                    He/She has been awarded <strong id="cert-grade">A+</strong> Grade.
                </div>

                <div class="marks-info">
                    <strong>Marks Obtained: </strong><span id="cert-marks-obtained">0</span> / <span id="cert-total-marks">100</span><br>
                    <strong>Percentage: </strong><span id="cert-percentage">0</span>%
                </div>
                
                <div class="examiner-signature">
                    <div class="signature-line"></div>
                    <strong>Examiner</strong>
                </div>
            </div>
            
            <div class="certificate-footer">
                <div class="grade-legend">
                    Grade LEGEND : A+ = Over 85%, A = 75% - 84%, B = 65% - 74%, C = 55% - 64%, D = 50% - 54%
                </div>
                <div class="contact-info">
                    Visit Us at : www.lmbinfo.com | Email : hr@lnbinfo.com<br>
                    H.O.: HRB Computer Education, 302, Kailash Sagar Complex, Above Shi Bank Nr. GII-5 17-22 ROAD Mob. 9737040893
                </div>
            </div>
        </div>
    </div>

    <!-- Printable Area (hidden by default) -->
    <div id="printable-certificate" style="display: none;"></div>

    <!-- Generate Certificate Modal -->
    <div class="modal fade" id="generateCertificateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Generate Certificate</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <?php if(count($students) > 0): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Select Student</label>
                                        <select name="student_id" class="form-select" required id="studentSelect">
                                            <option value="">Choose Student...</option>
                                            <?php foreach($students as $student): ?>
                                                <option value="<?php echo $student['id']; ?>" 
                                                        data-course="<?php echo htmlspecialchars($student['course'] ?? $student['course_name'] ?? ''); ?>"
                                                        data-duration="<?php echo htmlspecialchars($student['course_duration'] ?? '6 Months'); ?>">
                                                    <?php 
                                                    $display_text = $student['student_id'] . ' - ' . $student['full_name'];
                                                    if(isset($student['course']) && !empty($student['course'])) {
                                                        $display_text .= ' - ' . $student['course'];
                                                    } elseif(isset($student['course_name']) && !empty($student['course_name'])) {
                                                        $display_text .= ' - ' . $student['course_name'];
                                                    }
                                                    echo htmlspecialchars($display_text); 
                                                    ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Course</label>
                                        <input type="text" name="course" class="form-control" id="courseDisplay" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Duration</label>
                                        <input type="text" name="duration" class="form-control" id="durationDisplay" placeholder="e.g., 6 Months" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Center Name</label>
                                        <input type="text" name="center_name" class="form-control" placeholder="Enter center name" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Marks Obtained</label>
                                        <input type="number" name="marks_obtained" class="form-control" id="marksObtained" min="0" step="0.01" placeholder="Enter marks" required oninput="calculatePercentage()">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Total Marks</label>
                                        <input type="number" name="total_marks" class="form-control" id="totalMarks" min="1" step="0.01" placeholder="Total marks" required oninput="calculatePercentage()">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Percentage</label>
                                        <input type="text" name="percentage" class="form-control auto-calculate" id="percentageDisplay" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Grade</label>
                                        <input type="text" name="grade" class="form-control auto-calculate" id="gradeDisplay" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Grade Description</label>
                                        <input type="text" class="form-control" id="gradeDescription" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <input type="hidden" name="exam_id" id="exam_id" value="1">
                            <input type="hidden" name="generate_certificate" value="1">
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <h5>No Students Found</h5>
                                <p>Please add students to the database first before generating certificates.</p>
                                <a href="students.php" class="btn btn-primary">Manage Students</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <?php if(count($students) > 0): ?>
                            <button type="submit" class="btn btn-primary">Generate Certificate</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        // Certificate data storage
        const certificatesData = <?php echo json_encode($certificates); ?>;

        // Update fields when student is selected
        document.getElementById('studentSelect').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            var course = selectedOption.getAttribute('data-course');
            var duration = selectedOption.getAttribute('data-duration');
            
            document.getElementById('courseDisplay').value = course || '';
            document.getElementById('durationDisplay').value = duration || '';
        });

        // Calculate percentage and grade automatically
        function calculatePercentage() {
            const marksObtained = parseFloat(document.getElementById('marksObtained').value) || 0;
            const totalMarks = parseFloat(document.getElementById('totalMarks').value) || 1;
            
            if (totalMarks > 0) {
                const percentage = (marksObtained / totalMarks) * 100;
                document.getElementById('percentageDisplay').value = percentage.toFixed(2);
                
                // Calculate grade
                const grade = calculateGrade(percentage);
                document.getElementById('gradeDisplay').value = grade;
                
                // Set grade description
                const gradeDesc = getGradeDescription(grade);
                document.getElementById('gradeDescription').value = gradeDesc;
            }
        }

        function calculateGrade(percentage) {
            if (percentage >= 85) return 'A+';
            if (percentage >= 75) return 'A';
            if (percentage >= 65) return 'B';
            if (percentage >= 55) return 'C';
            if (percentage >= 50) return 'D';
            return 'F';
        }

        function getGradeDescription(grade) {
            const descriptions = {
                'A+': 'Excellent - Over 85%',
                'A': 'Very Good - 75% to 84%',
                'B': 'Good - 65% to 74%',
                'C': 'Average - 55% to 64%',
                'D': 'Pass - 50% to 54%',
                'F': 'Fail - Below 50%'
            };
            return descriptions[grade] || 'Invalid Grade';
        }

        // Create certificate HTML for a specific certificate ID
        function createCertificateHTML(certificateId) {
            const certData = certificatesData.find(cert => cert.id == certificateId);
            if (!certData) return '';

            return `
                <div class="certificate">
                    <div class="certificate-header">
                        <h1>H & B</h1>
                        <h2>COMPUTER EDUCATION</h2>
                        <div class="subtitle">
                            Joint Venture With NSVT. Govt. Of India, NCT - New Delhi Reg. No. 1990/4/311<br>
                            Govt. of Gujarat Reg. No. GUJ/1755 & F/1703<br>
                            An Autonomous Body for National Vocational Skill Development Mission
                        </div>
                    </div>
                    
                    <div class="certificate-body">
                        <h3 style="font-size: 2rem; margin-bottom: 30px; color: #8B4513;">Certificate</h3>
                        
                        <div class="certificate-text">
                            This is to certify that Mr/Mrs/Miss <span class="student-name">${certData.full_name}</span><br>
                            With his/her Roll No. <strong>${certData.student_id}</strong> having successfully passed the examination for<br>
                            NSVT <strong>${certData.course}</strong> at <strong>${certData.center_name || 'Main Center'}</strong> with duration of <strong>${certData.duration || '6 Months'}</strong>.<br>
                            He/She has been awarded <strong>${certData.grade}</strong> Grade.
                        </div>

                        ${certData.marks_obtained && certData.total_marks ? `
                        <div class="marks-info">
                            <strong>Marks Obtained: </strong>${certData.marks_obtained} / ${certData.total_marks}<br>
                            <strong>Percentage: </strong>${certData.percentage}%
                        </div>
                        ` : ''}
                        
                        <div class="examiner-signature">
                            <div class="signature-line"></div>
                            <strong>Examiner</strong>
                        </div>
                    </div>
                    
                    <div class="certificate-footer">
                        <div class="grade-legend">
                            Grade LEGEND : A+ = Over 85%, A = 75% - 84%, B = 65% - 74%, C = 55% - 64%, D = 50% - 54%
                        </div>
                        <div class="contact-info">
                            Visit Us at : www.lmbinfo.com | Email : hr@lnbinfo.com<br>
                            H.O.: HRB Computer Education, 302, Kailash Sagar Complex, Above Shi Bank Nr. GII-5 17-22 ROAD Mob. 9737040893
                        </div>
                    </div>
                </div>
            `;
        }

        // Download Certificate as PDF
        function downloadCertificate(certificateId) {
            const certificateHTML = createCertificateHTML(certificateId);
            const printableArea = document.getElementById('printable-certificate');
            printableArea.innerHTML = certificateHTML;
            printableArea.style.display = 'block';

            html2canvas(printableArea, {
                scale: 3,
                useCORS: true,
                logging: false,
                backgroundColor: '#f9f3e9'
            }).then(canvas => {
                printableArea.style.display = 'none';

                // Convert canvas to PDF
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('l', 'mm', 'a4');
                const imgData = canvas.toDataURL('image/png', 1.0);
                const imgWidth = 297; // A4 landscape width in mm
                const imgHeight = canvas.height * imgWidth / canvas.width;

                // Add image to PDF
                doc.addImage(imgData, 'PNG', 0, 0, imgWidth, imgHeight);
                
                // Save PDF
                doc.save(`certificate-${certificateId}-${certificatesData.find(cert => cert.id == certificateId).student_id}.pdf`);
                
                // Update download status
                updateDownloadStatus(certificateId);
            }).catch(error => {
                console.error('Error generating PDF:', error);
                alert('Error generating PDF. Please try again.');
                printableArea.style.display = 'none';
            });
        }

        // Print Certificate
        function printCertificate(certificateId) {
            const certificateHTML = createCertificateHTML(certificateId);
            const printableArea = document.getElementById('printable-certificate');
            printableArea.innerHTML = certificateHTML;
            printableArea.style.display = 'block';

            setTimeout(() => {
                window.print();
                
                setTimeout(() => {
                    printableArea.style.display = 'none';
                    printableArea.innerHTML = '';
                }, 100);
                
                // Update download status
                updateDownloadStatus(certificateId);
            }, 500);
        }

        // Update download status in database
        function updateDownloadStatus(certificateId) {
            fetch(`download_certificate.php?download_id=${certificateId}&ajax=1`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    }
                })
                .catch(error => console.error('Error updating download status:', error));
        }

        // Auto-show modal if there's an error
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('generateCertificateModal'));
                modal.show();
            });
        <?php endif; ?>
    </script>
    
</body>
</html>