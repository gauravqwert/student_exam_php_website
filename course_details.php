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

// Add course
if($_POST && isset($_POST['add_course'])) {
    $course_name = $_POST['course_name'];
    $course_code = $_POST['course_code'];
    $duration = $_POST['duration'];
    $fees = $_POST['fees'];
    $description = $_POST['description'];
    
    $query = "INSERT INTO courses (course_name, course_code, duration, fees, description) 
              VALUES (:course_name, :course_code, :duration, :fees, :description)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':course_name' => $course_name,
        ':course_code' => $course_code,
        ':duration' => $duration,
        ':fees' => $fees,
        ':description' => $description
    ])) {
        $_SESSION['success'] = "Course added successfully!";
    } else {
        $_SESSION['error'] = "Failed to add course!";
    }
    header("Location: course_details.php");
    exit();
}

// Update course
if($_POST && isset($_POST['update_course'])) {
    $id = $_POST['id'];
    $course_name = $_POST['course_name'];
    $course_code = $_POST['course_code'];
    $duration = $_POST['duration'];
    $fees = $_POST['fees'];
    $description = $_POST['description'];
    
    $query = "UPDATE courses SET course_name = :course_name, course_code = :course_code, 
              duration = :duration, fees = :fees, description = :description 
              WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':course_name' => $course_name,
        ':course_code' => $course_code,
        ':duration' => $duration,
        ':fees' => $fees,
        ':description' => $description
    ])) {
        $_SESSION['success'] = "Course updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update course!";
    }
    header("Location: course_details.php");
    exit();
}

// Delete course
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // Check if any students are enrolled in this course
    $check_query = "SELECT COUNT(*) as student_count FROM students WHERE course LIKE (SELECT course_name FROM courses WHERE id = :id)";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([':id' => $id]);
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($result['student_count'] > 0) {
        $_SESSION['error'] = "Cannot delete course! There are students enrolled in this course.";
    } else {
        $query = "DELETE FROM courses WHERE id = :id";
        $stmt = $db->prepare($query);
        
        if($stmt->execute([':id' => $id])) {
            $_SESSION['success'] = "Course deleted successfully!";
        } else {
            $_SESSION['error'] = "Failed to delete course!";
        }
    }
    header("Location: course_details.php");
    exit();
}

// Add exam questions
if($_POST && isset($_POST['add_exam_questions'])) {
    $course_id = $_POST['course_id'];
    $exam_date = $_POST['exam_date'];
    $questions = $_POST['questions'];
    
    $success_count = 0;
    $error_count = 0;
    
    try {
        // Start transaction
        $db->beginTransaction();
        
        // First, create an exam request
        $exam_request_query = "INSERT INTO exam_requests (course_id, request_date, exam_date, status) 
                              VALUES (:course_id, CURDATE(), :exam_date, 'approved')";
        $exam_request_stmt = $db->prepare($exam_request_query);
        
        if($exam_request_stmt->execute([
            ':course_id' => $course_id,
            ':exam_date' => $exam_date
        ])) {
            $exam_id = $db->lastInsertId();
            
            // Now add all questions for this exam
            foreach($questions as $question) {
                if(!empty($question['question_text']) && !empty($question['option_a']) && 
                   !empty($question['option_b']) && !empty($question['correct_answer'])) {
                    
                    $query = "INSERT INTO exam_questions (exam_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) 
                              VALUES (:exam_id, :question_number, :question_text, :option_a, :option_b, :option_c, :option_d, :correct_answer, :marks)";
                    $stmt = $db->prepare($query);
                    
                    if($stmt->execute([
                        ':exam_id' => $exam_id,
                        ':question_number' => $question['question_number'],
                        ':question_text' => $question['question_text'],
                        ':option_a' => $question['option_a'],
                        ':option_b' => $question['option_b'],
                        ':option_c' => $question['option_c'],
                        ':option_d' => $question['option_d'],
                        ':correct_answer' => $question['correct_answer'],
                        ':marks' => $question['marks']
                    ])) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
            }
            
            // Commit transaction
            $db->commit();
            
            if($success_count > 0) {
                $_SESSION['success'] = "Successfully created exam with $success_count question(s)!";
            }
            if($error_count > 0) {
                $_SESSION['error'] = "Failed to add $error_count question(s)!";
            }
        } else {
            $db->rollBack();
            $_SESSION['error'] = "Failed to create exam request!";
        }
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header("Location: course_details.php");
    exit();
}

// Update exam question
if($_POST && isset($_POST['update_exam_question'])) {
    $id = $_POST['id'];
    $question_number = $_POST['question_number'];
    $question_text = $_POST['question_text'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct_answer = $_POST['correct_answer'];
    $marks = $_POST['marks'];
    
    $query = "UPDATE exam_questions SET 
              question_number = :question_number,
              question_text = :question_text,
              option_a = :option_a,
              option_b = :option_b,
              option_c = :option_c,
              option_d = :option_d,
              correct_answer = :correct_answer,
              marks = :marks
              WHERE id = :id";
    
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':question_number' => $question_number,
        ':question_text' => $question_text,
        ':option_a' => $option_a,
        ':option_b' => $option_b,
        ':option_c' => $option_c,
        ':option_d' => $option_d,
        ':correct_answer' => $correct_answer,
        ':marks' => $marks
    ])) {
        $_SESSION['success'] = "Question updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update question!";
    }
    header("Location: course_details.php");
    exit();
}

// Delete exam question
if(isset($_GET['delete_question_id'])) {
    $id = $_GET['delete_question_id'];
    
    $query = "DELETE FROM exam_questions WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "Question deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete question!";
    }
    header("Location: course_details.php");
    exit();
}

// Get courses
$courses = $db->query("SELECT * FROM courses ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get exam questions with course details
$exam_questions_query = "
    SELECT eq.*, c.course_name, c.course_code, er.exam_date, er.status
    FROM exam_questions eq 
    JOIN exam_requests er ON eq.exam_id = er.id 
    JOIN courses c ON er.course_id = c.id 
    ORDER BY er.exam_date DESC, eq.question_number
";
$exam_questions = $db->query($exam_questions_query)->fetchAll(PDO::FETCH_ASSOC);

// Group exam questions by exam for display
$questions_by_exam = [];
foreach($exam_questions as $question) {
    $exam_id = $question['exam_id'];
    if(!isset($questions_by_exam[$exam_id])) {
        $questions_by_exam[$exam_id] = [
            'course_name' => $question['course_name'],
            'course_code' => $question['course_code'],
            'exam_date' => $question['exam_date'],
            'status' => $question['status'],
            'questions' => []
        ];
    }
    $questions_by_exam[$exam_id]['questions'][] = $question;
}

// Get question counts for each course
$question_counts = [];
foreach($courses as $course) {
    $count_query = "SELECT COUNT(*) as question_count 
                   FROM exam_questions eq 
                   JOIN exam_requests er ON eq.exam_id = er.id 
                   WHERE er.course_id = :course_id";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute([':course_id' => $course['id']]);
    $result = $count_stmt->fetch(PDO::FETCH_ASSOC);
    $question_counts[$course['id']] = $result['question_count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Details - NSVT®-AEC</title>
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

        .sidebar-menu {
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.3) rgba(255,255,255,0.1);
        }

        .action-buttons .btn {
            flex: 1;
        }

        .course-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .fees-badge {
            font-size: 0.8rem;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .exam-count-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }

        .question-form {
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
        }

        .remove-question {
            margin-top: 1.5rem;
        }

        .exam-table th {
            background-color: var(--primary);
            color: white;
        }

        .exam-date-badge {
            font-size: 0.75rem;
        }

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
                    <h3>Course Details</h3>
                    <div>
                        <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addExamModal">
                            <i class="fas fa-file-alt"></i> Create Exam Paper
                        </button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                            <i class="fas fa-plus"></i> Add New Course
                        </button>
                    </div>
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

                <!-- Courses Section -->
                <h4 class="mt-5 mb-3">Courses</h4>
                <?php if(count($courses) > 0): ?>
                    <div class="row">
                        <?php foreach($courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 course-card position-relative">
                                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($course['course_name']); ?></h5>
                                    <span class="badge bg-light text-dark fees-badge">₹<?php echo number_format($course['fees'], 2); ?></span>
                                </div>
                                <div class="card-body">
                                    <p class="card-text">
                                        <strong>Course Code:</strong> 
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($course['course_code']); ?></span>
                                    </p>
                                    <p class="card-text">
                                        <strong>Duration:</strong> 
                                        <?php echo htmlspecialchars($course['duration']); ?>
                                    </p>
                                    <?php if($course['description']): ?>
                                        <p class="card-text">
                                            <strong>Description:</strong> 
                                            <?php echo htmlspecialchars($course['description']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            Created: <?php echo date('d-M-Y', strtotime($course['created_at'])); ?>
                                        </small>
                                    </p>
                                </div>
                                <div class="card-footer">
                                    <div class="btn-group w-100 action-buttons">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editCourseModal" 
                                                onclick="editCourse(
                                                    '<?php echo $course['id']; ?>',
                                                    '<?php echo htmlspecialchars($course['course_name'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($course['course_code'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($course['duration'], ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars($course['fees'], ENT_QUOTES); ?>',
                                                    `<?php echo htmlspecialchars($course['description'], ENT_QUOTES); ?>`
                                                )">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteCourseModal" 
                                                onclick="setDeleteId(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['course_name'], ENT_QUOTES); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                                <?php if(isset($question_counts[$course['id']]) && $question_counts[$course['id']] > 0): ?>
                                    <span class="badge bg-success exam-count-badge">
                                        <i class="fas fa-file-alt"></i> <?php echo $question_counts[$course['id']]; ?> Questions
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-book fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No Courses Available</h4>
                        <p class="text-muted">Add your first course to get started.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
                            <i class="fas fa-plus"></i> Add First Course
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Exam Questions Section -->
                <?php if(count($exam_questions) > 0): ?>
                    <h4 class="mt-5 mb-3">Exam Papers</h4>
                    <?php foreach($questions_by_exam as $exam_id => $exam_data): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <?php echo htmlspecialchars($exam_data['course_name']); ?> 
                                <small>(<?php echo htmlspecialchars($exam_data['course_code']); ?>)</small>
                            </h5>
                            <div>
                                <span class="badge bg-light text-dark exam-date-badge">
                                    <i class="fas fa-calendar"></i> 
                                    <?php echo date('d-M-Y', strtotime($exam_data['exam_date'])); ?>
                                </span>
                                <span class="badge bg-<?php echo $exam_data['status'] == 'approved' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($exam_data['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped exam-table">
                                    <thead>
                                        <tr>
                                            <th>Question No.</th>
                                            <th>Question</th>
                                            <th>Marks</th>
                                            <th>Correct Answer</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($exam_data['questions'] as $question): ?>
                                        <tr>
                                            <td>Q<?php echo htmlspecialchars($question['question_number']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($question['question_text'], 0, 100)); ?><?php echo strlen($question['question_text']) > 100 ? '...' : ''; ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($question['marks']); ?> Marks</span></td>
                                            <td><span class="badge bg-success"><?php echo htmlspecialchars($question['correct_answer']); ?></span></td>
                                            <td>
                                                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editQuestionModal" 
                                                        onclick="editQuestion(
                                                            '<?php echo $question['id']; ?>',
                                                            '<?php echo $question['question_number']; ?>',
                                                            `<?php echo htmlspecialchars($question['question_text'], ENT_QUOTES); ?>`,
                                                            '<?php echo htmlspecialchars($question['option_a'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($question['option_b'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($question['option_c'], ENT_QUOTES); ?>',
                                                            '<?php echo htmlspecialchars($question['option_d'], ENT_QUOTES); ?>',
                                                            '<?php echo $question['correct_answer']; ?>',
                                                            '<?php echo $question['marks']; ?>'
                                                        )">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteQuestionModal" 
                                                        onclick="setDeleteQuestionId(<?php echo $question['id']; ?>, 'Q<?php echo $question['question_number']; ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Course Modal -->
    <div class="modal fade" id="addCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Course</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="course_name" class="form-control" placeholder="e.g., Computer Science" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Course Code</label>
                            <input type="text" name="course_code" class="form-control" placeholder="e.g., CS101" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration</label>
                            <input type="text" name="duration" class="form-control" placeholder="e.g., 6 Months" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fees (₹)</label>
                            <input type="number" name="fees" class="form-control" placeholder="e.g., 15000" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Course description..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Course Modal -->
    <div class="modal fade" id="editCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Course</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="course_name" id="edit_course_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Course Code</label>
                            <input type="text" name="course_code" id="edit_course_code" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration</label>
                            <input type="text" name="duration" id="edit_duration" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fees (₹)</label>
                            <input type="number" name="fees" id="edit_fees" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_course" class="btn btn-warning">Update Course</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Exam Paper Modal -->
    <div class="modal fade" id="addExamModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Create Exam Paper</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="examQuestionsForm">
                    <div class="modal-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Select Course</label>
                                <select name="course_id" class="form-select" required id="courseSelect">
                                    <option value="">-- Select Course --</option>
                                    <?php foreach($courses as $course): ?>
                                        <option value="<?php echo $course['id']; ?>">
                                            <?php echo htmlspecialchars($course['course_name']); ?> (<?php echo htmlspecialchars($course['course_code']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Exam Date</label>
                                <input type="date" name="exam_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-12 d-flex justify-content-between align-items-center">
                                <h6>Exam Questions</h6>
                                <button type="button" class="btn btn-primary" id="addQuestionBtn">
                                    <i class="fas fa-plus"></i> Add Another Question
                                </button>
                            </div>
                        </div>
                        
                        <div id="questionsContainer">
                            <!-- Questions will be added here dynamically -->
                            <div class="question-form" id="question-0">
                                <h6>Question 1</h6>
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Q.No.</label>
                                        <input type="number" name="questions[0][question_number]" class="form-control" min="1" value="1" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Marks</label>
                                        <input type="number" name="questions[0][marks]" class="form-control" min="1" value="1" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Question Text</label>
                                    <textarea name="questions[0][question_text]" class="form-control" rows="2" placeholder="Enter the question..." required></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Option A</label>
                                        <input type="text" name="questions[0][option_a]" class="form-control" placeholder="Enter option A" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Option B</label>
                                        <input type="text" name="questions[0][option_b]" class="form-control" placeholder="Enter option B" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Option C</label>
                                        <input type="text" name="questions[0][option_c]" class="form-control" placeholder="Enter option C">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Option D</label>
                                        <input type="text" name="questions[0][option_d]" class="form-control" placeholder="Enter option D">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Correct Answer</label>
                                    <select name="questions[0][correct_answer]" class="form-select" required>
                                        <option value="">-- Select Correct Answer --</option>
                                        <option value="A">Option A</option>
                                        <option value="B">Option B</option>
                                        <option value="C">Option C</option>
                                        <option value="D">Option D</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_exam_questions" class="btn btn-success">Create Exam Paper</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Question Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit Question</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_question_id">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Question Number</label>
                                <input type="number" name="question_number" id="edit_question_number" class="form-control" min="1" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Marks</label>
                                <input type="number" name="marks" id="edit_marks" class="form-control" min="1" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Question Text</label>
                            <textarea name="question_text" id="edit_question_text" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option A</label>
                                <input type="text" name="option_a" id="edit_option_a" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option B</label>
                                <input type="text" name="option_b" id="edit_option_b" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option C</label>
                                <input type="text" name="option_c" id="edit_option_c" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option D</label>
                                <input type="text" name="option_d" id="edit_option_d" class="form-control">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Correct Answer</label>
                            <select name="correct_answer" id="edit_correct_answer" class="form-select" required>
                                <option value="">-- Select Correct Answer --</option>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_exam_question" class="btn btn-warning">Update Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Course Confirmation Modal -->
    <div class="modal fade" id="deleteCourseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete course: <strong id="deleteCourseName"></strong>?</p>
                    <p class="text-warning">
                        <i class="fas fa-exclamation-triangle"></i> 
                        This action will fail if there are students enrolled in this course.
                    </p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete Course</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Question Confirmation Modal -->
    <div class="modal fade" id="deleteQuestionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete question: <strong id="deleteQuestionName"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteQuestionConfirmBtn" class="btn btn-danger">Delete Question</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let questionCount = 1;

        // Function to populate edit modal with course data
        function editCourse(id, courseName, courseCode, duration, fees, description) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_course_name').value = courseName;
            document.getElementById('edit_course_code').value = courseCode;
            document.getElementById('edit_duration').value = duration;
            document.getElementById('edit_fees').value = fees;
            document.getElementById('edit_description').value = description;
        }

        // Function to populate edit modal with question data
        function editQuestion(id, questionNumber, questionText, optionA, optionB, optionC, optionD, correctAnswer, marks) {
            document.getElementById('edit_question_id').value = id;
            document.getElementById('edit_question_number').value = questionNumber;
            document.getElementById('edit_question_text').value = questionText;
            document.getElementById('edit_option_a').value = optionA;
            document.getElementById('edit_option_b').value = optionB;
            document.getElementById('edit_option_c').value = optionC;
            document.getElementById('edit_option_d').value = optionD;
            document.getElementById('edit_correct_answer').value = correctAnswer;
            document.getElementById('edit_marks').value = marks;
        }

        // Function to set delete confirmation for course
        function setDeleteId(id, courseName) {
            document.getElementById('deleteCourseName').textContent = courseName;
            document.getElementById('deleteConfirmBtn').href = 'course_details.php?delete_id=' + id;
        }

        // Function to set delete confirmation for question
        function setDeleteQuestionId(id, questionName) {
            document.getElementById('deleteQuestionName').textContent = questionName;
            document.getElementById('deleteQuestionConfirmBtn').href = 'course_details.php?delete_question_id=' + id;
        }

        // Add question form dynamically
        document.getElementById('addQuestionBtn').addEventListener('click', function() {
            const container = document.getElementById('questionsContainer');
            const newQuestion = document.createElement('div');
            newQuestion.className = 'question-form';
            newQuestion.id = 'question-' + questionCount;
            
            newQuestion.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6>Question ${questionCount + 1}</h6>
                    <button type="button" class="btn btn-sm btn-danger remove-question" onclick="removeQuestion(${questionCount})">
                        <i class="fas fa-times"></i> Remove
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Q.No.</label>
                        <input type="number" name="questions[${questionCount}][question_number]" class="form-control" min="1" value="${questionCount + 1}" required>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Marks</label>
                        <input type="number" name="questions[${questionCount}][marks]" class="form-control" min="1" value="1" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Question Text</label>
                    <textarea name="questions[${questionCount}][question_text]" class="form-control" rows="2" placeholder="Enter the question..." required></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Option A</label>
                        <input type="text" name="questions[${questionCount}][option_a]" class="form-control" placeholder="Enter option A" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Option B</label>
                        <input type="text" name="questions[${questionCount}][option_b]" class="form-control" placeholder="Enter option B" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Option C</label>
                        <input type="text" name="questions[${questionCount}][option_c]" class="form-control" placeholder="Enter option C">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Option D</label>
                        <input type="text" name="questions[${questionCount}][option_d]" class="form-control" placeholder="Enter option D">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Correct Answer</label>
                    <select name="questions[${questionCount}][correct_answer]" class="form-select" required>
                        <option value="">-- Select Correct Answer --</option>
                        <option value="A">Option A</option>
                        <option value="B">Option B</option>
                        <option value="C">Option C</option>
                        <option value="D">Option D</option>
                    </select>
                </div>
            `;
            
            container.appendChild(newQuestion);
            questionCount++;
        });

        // Remove question form
        function removeQuestion(index) {
            const questionElement = document.getElementById('question-' + index);
            if (questionElement) {
                questionElement.remove();
                // Update question numbers for remaining questions
                updateQuestionNumbers();
            }
        }

        // Update question numbers after removal
        function updateQuestionNumbers() {
            const questions = document.querySelectorAll('.question-form');
            questions.forEach((question, index) => {
                const header = question.querySelector('h6');
                if (header) {
                    header.textContent = `Question ${index + 1}`;
                }
                // Update the array index in the form names
                const inputs = question.querySelectorAll('input, textarea, select');
                inputs.forEach(input => {
                    const name = input.getAttribute('name');
                    if (name && name.includes('questions[')) {
                        input.setAttribute('name', name.replace(/questions\[\d+\]/, `questions[${index}]`));
                    }
                });
            });
            questionCount = questions.length;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['add_course'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('addCourseModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_course'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editCourseModal'));
                    editModal.show();
                <?php elseif(isset($_POST['add_exam_questions'])): ?>
                    var examModal = new bootstrap.Modal(document.getElementById('addExamModal'));
                    examModal.show();
                <?php elseif(isset($_POST['update_exam_question'])): ?>
                    var editQuestionModal = new bootstrap.Modal(document.getElementById('editQuestionModal'));
                    editQuestionModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>
    </script>
</body>
</html>