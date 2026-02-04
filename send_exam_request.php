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

// Get students and courses
$students = $db->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
$courses = $db->query("SELECT * FROM courses")->fetchAll(PDO::FETCH_ASSOC);

// Send exam request
if($_POST && isset($_POST['send_request'])) {
    $student_id = $_POST['student_id'];
    $course_id = $_POST['course_id'];
    $exam_date = $_POST['exam_date'];
    
    $query = "INSERT INTO exam_requests (student_id, course_id, request_date, exam_date, status) 
              VALUES (:student_id, :course_id, CURDATE(), :exam_date, 'pending')";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':student_id' => $student_id,
        ':course_id' => $course_id,
        ':exam_date' => $exam_date
    ])) {
        $_SESSION['success'] = "Exam request sent successfully!";
    } else {
        $_SESSION['error'] = "Failed to send exam request!";
    }
    header("Location: send_exam_request.php");
    exit();
}

// Update exam request
if($_POST && isset($_POST['update_request'])) {
    $id = $_POST['id'];
    $exam_date = $_POST['exam_date'];
    
    $query = "UPDATE exam_requests SET exam_date = :exam_date WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':exam_date' => $exam_date
    ])) {
        $_SESSION['success'] = "Exam request updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update exam request!";
    }
    header("Location: send_exam_request.php");
    exit();
}

// Delete exam request
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM exam_requests WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Exam request deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete exam request!";
    }
    header("Location: send_exam_request.php");
    exit();
}

// Update status (approve/reject)
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if($action == 'approve') {
        $status = 'approved';
        $message = "Exam request approved successfully!";
    } elseif($action == 'reject') {
        $status = 'rejected';
        $message = "Exam request rejected successfully!";
    }
    
    $query = "UPDATE exam_requests SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':status' => $status, ':id' => $id])) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Failed to update exam request status!";
    }
    header("Location: send_exam_request.php");
    exit();
}

// Get exam requests
$query = "SELECT er.*, s.full_name, s.student_id, c.course_name 
          FROM exam_requests er 
          JOIN students s ON er.student_id = s.id 
          JOIN courses c ON er.course_id = c.id 
          ORDER BY er.request_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$exam_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Exam Request - NSVT®-AEC</title>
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
        
        /* Sidebar Styles with Scroll */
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

        /* Radio Button Styling */
        .radio-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            position: relative;
        }

        .radio-option:hover {
            border-color: var(--primary);
            background: #f8f9ff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(78, 84, 200, 0.1);
        }

        .radio-option.selected {
            border-color: var(--primary);
            background: linear-gradient(45deg, var(--primary), var(--secondary));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 84, 200, 0.3);
        }

        .radio-option.selected .option-text,
        .radio-option.selected .option-details {
            color: white !important;
        }

        .radio-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }

        .option-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .radio-check {
            width: 20px;
            height: 20px;
            border: 2px solid #dee2e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-shrink: 0;
            position: relative;
        }

        .radio-option.selected .radio-check {
            border-color: white;
            background: white;
        }

        .radio-option.selected .radio-check::after {
            content: '';
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
            position: absolute;
        }

        .option-text {
            flex: 1;
            font-weight: 500;
            color: #333;
            transition: color 0.3s ease;
        }

        .option-details {
            font-size: 0.85rem;
            opacity: 0.8;
            margin-top: 4px;
            color: #666;
            transition: color 0.3s ease;
        }

        .radio-group {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
            background: #f8f9fa;
        }

        .radio-group::-webkit-scrollbar {
            width: 6px;
        }

        .radio-group::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .radio-group::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .radio-group::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Selection State Indicator */
        .selection-indicator {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--success);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            opacity: 0;
            transform: scale(0);
            transition: all 0.3s ease;
        }

        .radio-option.selected .selection-indicator {
            opacity: 1;
            transform: scale(1);
        }

        /* Enhanced table styling */
        .table-hover tbody tr:hover {
            background-color: rgba(78, 84, 200, 0.05);
        }

        .status-badge {
            font-size: 0.8rem;
            padding: 6px 12px;
            border-radius: 20px;
        }

        .action-buttons .btn {
            margin: 2px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .action-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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
            
            .radio-option {
                padding: 12px;
            }
            
            .option-content {
                gap: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
           
            <?php include 'sidebar.php'; ?>
          
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Send Exam Request</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendRequestModal">
                        <i class="fas fa-paper-plane"></i> Send New Request
                    </button>
                </div>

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
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Exam Requests History</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($exam_requests) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Request Date</th>
                                            <th>Exam Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($exam_requests as $request): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($request['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($request['course_name']); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($request['request_date'])); ?></td>
                                            <td><?php echo date('d-M-Y', strtotime($request['exam_date'])); ?></td>
                                            <td>
                                                <span class="badge status-badge bg-<?php 
                                                    echo $request['status'] == 'approved' ? 'success' : 
                                                        ($request['status'] == 'rejected' ? 'danger' : 'warning'); 
                                                ?>">
                                                    <?php echo ucfirst($request['status']); ?>
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <?php if($request['status'] == 'pending'): ?>
                                                    <a href="send_exam_request.php?action=approve&id=<?php echo $request['id']; ?>" 
                                                       class="btn btn-sm btn-success" title="Approve">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="send_exam_request.php?action=reject&id=<?php echo $request['id']; ?>" 
                                                       class="btn btn-sm btn-danger" title="Reject">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editRequestModal" 
                                                        onclick="editRequest(
                                                            '<?php echo $request['id']; ?>',
                                                            '<?php echo date('Y-m-d', strtotime($request['exam_date'])); ?>'
                                                        )" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteRequestModal" 
                                                        onclick="setDeleteId(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['full_name'], ENT_QUOTES); ?>')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-paper-plane fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Exam Requests Sent Yet</h5>
                                <p class="text-muted">Send your first exam request using the button above.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Request Modal -->
    <div class="modal fade" id="sendRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Send Exam Request</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="examRequestForm">
                    <div class="modal-body">
                        <!-- Student Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold mb-3">
                                <i class="fas fa-user-graduate me-2"></i>Select Student
                            </label>
                            <div class="radio-group" id="studentRadioGroup">
                                <?php foreach($students as $student): ?>
                                    <label class="radio-option" for="student_<?php echo $student['id']; ?>">
                                        <input type="radio" name="student_id" id="student_<?php echo $student['id']; ?>" value="<?php echo $student['id']; ?>" required>
                                        <div class="option-content">
                                            <div class="radio-check"></div>
                                            <div class="option-text">
                                                <?php echo htmlspecialchars($student['full_name']); ?>
                                                <div class="option-details">
                                                    ID: <?php echo htmlspecialchars($student['student_id']); ?> 
                                                    | Course: <?php echo htmlspecialchars($student['course'] ?? 'Not assigned'); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="selection-indicator">
                                            <i class="fas fa-check"></i>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Course Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold mb-3">
                                <i class="fas fa-book me-2"></i>Select Course
                            </label>
                            <div class="radio-group" id="courseRadioGroup">
                                <?php foreach($courses as $course): ?>
                                    <label class="radio-option" for="course_<?php echo $course['id']; ?>">
                                        <input type="radio" name="course_id" id="course_<?php echo $course['id']; ?>" value="<?php echo $course['id']; ?>" required>
                                        <div class="option-content">
                                            <div class="radio-check"></div>
                                            <div class="option-text">
                                                <?php echo htmlspecialchars($course['course_name']); ?>
                                                <div class="option-details">
                                                    Course ID: <?php echo htmlspecialchars($course['id']); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="selection-indicator">
                                            <i class="fas fa-check"></i>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Exam Date -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-calendar-alt me-2"></i>Exam Date
                            </label>
                            <input type="date" name="exam_date" class="form-control form-control-lg" required min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <!-- Exam Details -->
                        <div class="alert alert-info">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-info-circle fa-2x me-3"></i>
                                <div>
                                    <strong class="d-block">Exam Details:</strong>
                                    <div class="row mt-2">
                                        <div class="col-md-4">
                                            <i class="fas fa-star text-warning me-2"></i>
                                            <strong>Total Marks:</strong> 100
                                        </div>
                                        <div class="col-md-4">
                                            <i class="fas fa-question-circle text-primary me-2"></i>
                                            <strong>Each Question:</strong> 1 Mark
                                        </div>
                                        <div class="col-md-4">
                                            <i class="fas fa-list-ol text-success me-2"></i>
                                            <strong>Total Questions:</strong> 100
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-md-12">
                                            <i class="fas fa-clock text-danger me-2"></i>
                                            <strong>Exam Duration:</strong> 120 Minutes
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="send_request" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Send Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Request Modal -->
    <div class="modal fade" id="editRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Exam Request</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Exam Date</label>
                            <input type="date" name="exam_date" id="edit_exam_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Exam Details:</strong> Total Marks: 100 | Each Question: 1 Mark | Total Questions: 100 | Duration: 120 Minutes
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_request" class="btn btn-warning">Update Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteRequestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete exam request for: <strong id="deleteStudentName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Request</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global state to track selections
        let selectedOptions = {
            student_id: null,
            course_id: null
        };

        // Function to populate edit modal with request data
        function editRequest(id, examDate) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_exam_date').value = examDate;
        }

        // Function to set delete confirmation
        function setDeleteId(id, studentName) {
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteConfirmBtn').href = 'send_exam_request.php?delete_id=' + id;
        }

        // Radio button selection functionality with persistent state
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize selections from stored state
            initializeSelections();

            // Handle radio button selection
            const radioOptions = document.querySelectorAll('.radio-option');
            radioOptions.forEach(option => {
                option.addEventListener('click', function(e) {
                    e.preventDefault();
                    const radioInput = this.querySelector('input[type="radio"]');
                    const groupName = radioInput.name;
                    
                    // Update selection
                    selectOption(groupName, radioInput.value, this);
                });
            });

            // Also handle direct radio input clicks
            const radioInputs = document.querySelectorAll('.radio-option input[type="radio"]');
            radioInputs.forEach(input => {
                input.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const option = this.closest('.radio-option');
                    const groupName = this.name;
                    
                    // Update selection
                    selectOption(groupName, this.value, option);
                });
            });

            // Set tomorrow's date as default for exam date
            var tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            var tomorrowFormatted = tomorrow.toISOString().split('T')[0];
            document.querySelector('input[name="exam_date"]').value = tomorrowFormatted;

            // Form validation
            document.getElementById('examRequestForm').addEventListener('submit', function(e) {
                const studentSelected = document.querySelector('input[name="student_id"]:checked');
                const courseSelected = document.querySelector('input[name="course_id"]:checked');
                
                if (!studentSelected || !courseSelected) {
                    e.preventDefault();
                    alert('Please select both a student and a course before submitting.');
                    return false;
                }
            });

            // Store selections when modal is about to be hidden
            const sendRequestModal = document.getElementById('sendRequestModal');
            sendRequestModal.addEventListener('hide.bs.modal', function() {
                storeSelections();
            });

            // Restore selections when modal is shown
            sendRequestModal.addEventListener('show.bs.modal', function() {
                restoreSelections();
            });
            
            // Initialize radio button states on page load
            initializeRadioStates();
        });

        // Function to select an option
        function selectOption(groupName, value, optionElement) {
            // Remove selected class from all options in the same group
            const sameGroupOptions = document.querySelectorAll(`.radio-option input[name="${groupName}"]`);
            sameGroupOptions.forEach(input => {
                input.checked = false;
                input.parentElement.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            optionElement.classList.add('selected');
            const radioInput = optionElement.querySelector('input[type="radio"]');
            radioInput.checked = true;
            
            // Update global state
            selectedOptions[groupName] = value;
            
            // Store in sessionStorage for persistence
            sessionStorage.setItem('examRequestSelections', JSON.stringify(selectedOptions));
        }

        // Function to initialize selections from stored state
        function initializeSelections() {
            const storedSelections = sessionStorage.getItem('examRequestSelections');
            if (storedSelections) {
                selectedOptions = JSON.parse(storedSelections);
            }
        }

        // Function to store current selections
        function storeSelections() {
            sessionStorage.setItem('examRequestSelections', JSON.stringify(selectedOptions));
        }

        // Function to restore selections when modal opens
        function restoreSelections() {
            const storedSelections = sessionStorage.getItem('examRequestSelections');
            if (storedSelections) {
                selectedOptions = JSON.parse(storedSelections);
                
                // Restore student selection
                if (selectedOptions.student_id) {
                    const studentInput = document.querySelector(`input[name="student_id"][value="${selectedOptions.student_id}"]`);
                    if (studentInput) {
                        studentInput.checked = true;
                        studentInput.parentElement.classList.add('selected');
                    }
                }
                
                // Restore course selection
                if (selectedOptions.course_id) {
                    const courseInput = document.querySelector(`input[name="course_id"][value="${selectedOptions.course_id}"]`);
                    if (courseInput) {
                        courseInput.checked = true;
                        courseInput.parentElement.classList.add('selected');
                    }
                }
            }
        }

        // Function to initialize radio button states
        function initializeRadioStates() {
            // Set up event listeners for all radio inputs
            const radioInputs = document.querySelectorAll('.radio-option input[type="radio"]');
            radioInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const option = this.closest('.radio-option');
                    const groupName = this.name;
                    
                    // Remove selected class from all options in the same group
                    document.querySelectorAll(`.radio-option input[name="${groupName}"]`).forEach(otherInput => {
                        otherInput.parentElement.classList.remove('selected');
                    });
                    
                    // Add selected class to current option
                    option.classList.add('selected');
                    
                    // Update global state
                    selectedOptions[groupName] = this.value;
                    sessionStorage.setItem('examRequestSelections', JSON.stringify(selectedOptions));
                });
            });
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['send_request'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('sendRequestModal'));
                    addModal.show();
                    // Restore selections when modal opens due to error
                    setTimeout(restoreSelections, 100);
                <?php elseif(isset($_POST['update_request'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editRequestModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>