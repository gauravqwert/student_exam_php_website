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

// Mark attendance
if($_POST && isset($_POST['mark_attendance'])) {
    $student_id = $_POST['student_id'];
    $course_id = $_POST['course_id'];
    $attendance_date = $_POST['attendance_date'];
    $status = $_POST['status'];
    
    // Check if attendance already exists for this student, course, and date
    $check_query = "SELECT id FROM attendance WHERE student_id = :student_id AND course_id = :course_id AND attendance_date = :attendance_date";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([
        ':student_id' => $student_id,
        ':course_id' => $course_id,
        ':attendance_date' => $attendance_date
    ]);
    
    if($check_stmt->rowCount() > 0) {
        $_SESSION['error'] = "Attendance already marked for this student on selected date!";
    } else {
        $query = "INSERT INTO attendance (student_id, course_id, attendance_date, status) 
                  VALUES (:student_id, :course_id, :attendance_date, :status)";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([
            ':student_id' => $student_id,
            ':course_id' => $course_id,
            ':attendance_date' => $attendance_date,
            ':status' => $status
        ])) {
            $_SESSION['success'] = "Attendance marked successfully!";
        } else {
            $_SESSION['error'] = "Failed to mark attendance!";
        }
    }
    header("Location: attendance_sheet.php");
    exit();
}

// Update attendance
if($_POST && isset($_POST['update_attendance'])) {
    $id = $_POST['id'];
    $attendance_date = $_POST['attendance_date'];
    $status = $_POST['status'];
    
    $query = "UPDATE attendance SET attendance_date = :attendance_date, status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':attendance_date' => $attendance_date,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "Attendance updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update attendance!";
    }
    header("Location: attendance_sheet.php");
    exit();
}

// Delete attendance
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM attendance WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Attendance record deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete attendance record!";
    }
    header("Location: attendance_sheet.php");
    exit();
}

// Get attendance records
$query = "SELECT a.*, s.full_name, s.student_id, c.course_name 
          FROM attendance a 
          JOIN students s ON a.student_id = s.id 
          JOIN courses c ON a.course_id = c.id 
          ORDER BY a.attendance_date DESC, s.full_name ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Sheet - NSVT®-AEC</title>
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

        .status-badge {
            min-width: 80px;
            display: inline-block;
            text-align: center;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .present-row {
            background-color: rgba(40, 167, 69, 0.05);
        }

        .absent-row {
            background-color: rgba(220, 53, 69, 0.05);
        }

        .today-attendance {
            border-left: 4px solid #007bff;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Attendance Sheet</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#markAttendanceModal">
                        <i class="fas fa-plus"></i> Mark Attendance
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
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Attendance Records</h5>
                        <span class="badge bg-light text-dark">
                            Total Records: <?php echo count($attendance_records); ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if(count($attendance_records) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($attendance_records as $record): 
                                            $is_today = date('Y-m-d') == $record['attendance_date'];
                                        ?>
                                        <tr class="<?php echo $record['status'] == 'present' ? 'present-row' : 'absent-row'; ?> <?php echo $is_today ? 'today-attendance' : ''; ?>">
                                            <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($record['course_name']); ?></td>
                                            <td>
                                                <?php echo date('d-M-Y', strtotime($record['attendance_date'])); ?>
                                                <?php if($is_today): ?>
                                                    <span class="badge bg-info">Today</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge status-badge bg-<?php echo $record['status'] == 'present' ? 'success' : 'danger'; ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editAttendanceModal" 
                                                        onclick="editAttendance(
                                                            '<?php echo $record['id']; ?>',
                                                            '<?php echo htmlspecialchars($record['student_id'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($record['full_name'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($record['course_name'], ENT_QUOTES); ?>',
                                                            '<?php echo date('Y-m-d', strtotime($record['attendance_date'])); ?>',
                                                            '<?php echo htmlspecialchars($record['status'], ENT_QUOTES); ?>'
                                                        )">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAttendanceModal" 
                                                        onclick="setDeleteId(<?php echo $record['id']; ?>, '<?php echo htmlspecialchars($record['full_name'], ENT_QUOTES); ?>', '<?php echo date('d-M-Y', strtotime($record['attendance_date'])); ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Attendance Records</h4>
                                <p class="text-muted">Mark your first attendance to get started.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#markAttendanceModal">
                                    <i class="fas fa-plus"></i> Mark First Attendance
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mark Attendance Modal -->
    <div class="modal fade" id="markAttendanceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Mark Attendance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Student</label>
                            <select name="student_id" class="form-select" required>
                                <option value="">Choose Student...</option>
                                <?php foreach($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Course</label>
                            <select name="course_id" class="form-select" required>
                                <option value="">Choose Course...</option>
                                <?php foreach($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>">
                                        <?php echo htmlspecialchars($course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="attendance_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="mark_attendance" class="btn btn-primary">Mark Attendance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Attendance Modal -->
    <div class="modal fade" id="editAttendanceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Attendance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Student</label>
                            <input type="text" class="form-control" id="edit_student_info" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Course</label>
                            <input type="text" class="form-control" id="edit_course_info" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="attendance_date" id="edit_attendance_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_attendance" class="btn btn-warning">Update Attendance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteAttendanceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete attendance record for: <strong id="deleteStudentName"></strong> on date: <strong id="deleteAttendanceDate"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Record</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
        // Function to populate edit modal with attendance data
        function editAttendance(id, studentId, studentName, courseName, attendanceDate, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_student_info').value = studentId + ' - ' + studentName;
            document.getElementById('edit_course_info').value = courseName;
            document.getElementById('edit_attendance_date').value = attendanceDate;
            document.getElementById('edit_status').value = status;
        }

        // Function to set delete confirmation
        function setDeleteId(id, studentName, attendanceDate) {
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteAttendanceDate').textContent = attendanceDate;
            document.getElementById('deleteConfirmBtn').href = 'attendance_sheet.php?delete_id=' + id;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['mark_attendance'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('markAttendanceModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_attendance'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editAttendanceModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>