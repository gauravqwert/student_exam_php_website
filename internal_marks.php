<?php
session_start();
if(!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Handle add marks
if($_POST && isset($_POST['add_marks'])) {
    $student_id = $_POST['student_id'];
    $course_id = $_POST['course_id'];
    $subject = $_POST['subject'];
    $marks_obtained = $_POST['marks_obtained'];
    $total_marks = $_POST['total_marks'];
    $exam_date = $_POST['exam_date'];
    
    $query = "INSERT INTO internal_marks (student_id, course_id, subject, marks_obtained, total_marks, exam_date) 
              VALUES (:student_id, :course_id, :subject, :marks_obtained, :total_marks, :exam_date)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':student_id' => $student_id,
        ':course_id' => $course_id,
        ':subject' => $subject,
        ':marks_obtained' => $marks_obtained,
        ':total_marks' => $total_marks,
        ':exam_date' => $exam_date
    ])) {
        $_SESSION['success'] = "Marks added successfully!";
    } else {
        $_SESSION['error'] = "Failed to add marks!";
    }
    header("Location: internal_marks.php");
    exit();
}

// Handle update marks
if($_POST && isset($_POST['update_marks'])) {
    $id = $_POST['id'];
    $subject = $_POST['subject'];
    $marks_obtained = $_POST['marks_obtained'];
    $total_marks = $_POST['total_marks'];
    $exam_date = $_POST['exam_date'];
    
    // Only update the fields that can be changed, not the foreign keys
    $query = "UPDATE internal_marks SET subject = :subject, marks_obtained = :marks_obtained, 
              total_marks = :total_marks, exam_date = :exam_date WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':subject' => $subject,
        ':marks_obtained' => $marks_obtained,
        ':total_marks' => $total_marks,
        ':exam_date' => $exam_date
    ])) {
        $_SESSION['success'] = "Marks updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update marks!";
    }
    header("Location: internal_marks.php");
    exit();
}

// Handle delete marks
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM internal_marks WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Marks deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete marks!";
    }
    header("Location: internal_marks.php");
    exit();
}

// Get internal marks with student details
$query = "SELECT im.*, s.full_name, s.student_id, c.course_name 
          FROM internal_marks im 
          JOIN students s ON im.student_id = s.id 
          JOIN courses c ON im.course_id = c.id 
          ORDER BY im.exam_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$marks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get students for dropdown
$students = $db->query("SELECT id, student_id, full_name FROM students ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// Get courses for dropdown
$courses = $db->query("SELECT id, course_name FROM courses ORDER BY course_name")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internal Marks - NSVT®-AEC</title>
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Internal Marks</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMarksModal">
                        <i class="fas fa-plus"></i> Add Marks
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
                    <div class="card-body">
                        <?php if(count($marks) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Subject</th>
                                            <th>Marks Obtained</th>
                                            <th>Total Marks</th>
                                            <th>Percentage</th>
                                            <th>Exam Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($marks as $mark): 
                                            $percentage = ($mark['marks_obtained'] / $mark['total_marks']) * 100;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($mark['student_id']); ?></td>
                                            <td><?php echo htmlspecialchars($mark['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($mark['course_name']); ?></td>
                                            <td><?php echo htmlspecialchars($mark['subject']); ?></td>
                                            <td><?php echo htmlspecialchars($mark['marks_obtained']); ?></td>
                                            <td><?php echo htmlspecialchars($mark['total_marks']); ?></td>
                                            <td>
                                                <span class="badge percentage-badge bg-<?php echo $percentage >= 40 ? 'success' : 'danger'; ?>">
                                                    <?php echo number_format($percentage, 2); ?>%
                                                </span>
                                            </td>
                                            <td><?php echo date('d-M-Y', strtotime($mark['exam_date'])); ?></td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editMarksModal" 
                                                        onclick="editMarks(
                                                            '<?php echo $mark['id']; ?>',
                                                            '<?php echo htmlspecialchars($mark['student_id'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($mark['full_name'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($mark['course_name'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($mark['subject'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($mark['marks_obtained'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($mark['total_marks'], ENT_QUOTES); ?>',
                                                            '<?php echo date('Y-m-d', strtotime($mark['exam_date'])); ?>'
                                                        )">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteMarksModal" 
                                                        onclick="setDeleteId(<?php echo $mark['id']; ?>, '<?php echo htmlspecialchars($mark['full_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($mark['subject'], ENT_QUOTES); ?>')">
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
                                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Internal Marks Added Yet</h5>
                                <p class="text-muted">Add your first internal marks using the button above.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Marks Modal -->
    <div class="modal fade" id="addMarksModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add Internal Marks</h5>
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
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" class="form-control" placeholder="Enter subject name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Marks Obtained</label>
                                    <input type="number" name="marks_obtained" class="form-control" min="0" step="0.01" placeholder="Enter marks" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Marks</label>
                                    <input type="number" name="total_marks" class="form-control" min="1" step="0.01" placeholder="Enter total marks" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Exam Date</label>
                            <input type="date" name="exam_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_marks" class="btn btn-primary">Add Marks</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Marks Modal -->
    <div class="modal fade" id="editMarksModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Internal Marks</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Student</label>
                            <input type="text" class="form-control" id="edit_student_info" readonly>
                            <input type="hidden" name="student_id" id="edit_student_id">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Course</label>
                            <input type="text" class="form-control" id="edit_course_info" readonly>
                            <input type="hidden" name="course_id" id="edit_course_id">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" id="edit_subject" class="form-control" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Marks Obtained</label>
                                    <input type="number" name="marks_obtained" id="edit_marks_obtained" class="form-control" min="0" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Marks</label>
                                    <input type="number" name="total_marks" id="edit_total_marks" class="form-control" min="1" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Exam Date</label>
                            <input type="date" name="exam_date" id="edit_exam_date" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_marks" class="btn btn-warning">Update Marks</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteMarksModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete marks for: <strong id="deleteStudentName"></strong> in subject: <strong id="deleteSubject"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Marks</a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
        // Function to populate edit modal with marks data
        function editMarks(id, studentId, studentName, courseName, subject, marksObtained, totalMarks, examDate) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_student_info').value = studentId + ' - ' + studentName;
            document.getElementById('edit_student_id').value = studentId;
            document.getElementById('edit_course_info').value = courseName;
            document.getElementById('edit_course_id').value = courseName;
            document.getElementById('edit_subject').value = subject;
            document.getElementById('edit_marks_obtained').value = marksObtained;
            document.getElementById('edit_total_marks').value = totalMarks;
            document.getElementById('edit_exam_date').value = examDate;
        }

        // Function to set delete confirmation
        function setDeleteId(id, studentName, subject) {
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteSubject').textContent = subject;
            document.getElementById('deleteConfirmBtn').href = 'internal_marks.php?delete_id=' + id;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['add_marks'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('addMarksModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_marks'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editMarksModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>

        // Set today's date as default for exam date
        document.addEventListener('DOMContentLoaded', function() {
            var today = new Date().toISOString().split('T')[0];
            document.querySelector('input[name="exam_date"]').value = today;
        });
    </script>
</body>
</html>