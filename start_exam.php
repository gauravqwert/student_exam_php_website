<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

if(!isset($_GET['exam_id'])) {
    header("Location: student_exams.php");
    exit();
}

$exam_id = $_GET['exam_id'];

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get exam details
$query = "SELECT er.*, c.course_name, s.full_name, s.student_id 
          FROM exam_requests er 
          JOIN courses c ON er.course_id = c.id 
          JOIN students s ON er.student_id = s.id 
          WHERE er.id = :exam_id AND er.student_id = :student_id AND er.status = 'approved'";
$stmt = $db->prepare($query);
$stmt->bindParam(':exam_id', $exam_id);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$exam) {
    header("Location: student_exams.php");
    exit();
}

// Check if exam already attempted
$check_query = "SELECT id FROM exam_results WHERE exam_id = :exam_id AND student_id = :student_id";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':exam_id', $exam_id);
$check_stmt->bindParam(':student_id', $_SESSION['student_id']);
$check_stmt->execute();

if($check_stmt->rowCount() > 0) {
    header("Location: exam_result.php?exam_id=" . $exam_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Exam - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        .exam-instructions {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
        }
        .instruction-card {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Exam Instructions</h3>
                    <a href="student_exams.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Exams
                    </a>
                </div>

                <div class="exam-instructions">
                    <div class="row">
                        <div class="col-md-8">
                            <h2 class="mb-4"><?php echo htmlspecialchars($exam['course_name']); ?> - Examination</h2>
                            
                            <div class="instruction-card">
                                <h4><i class="fas fa-user-graduate"></i> Student Information</h4>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($exam['full_name']); ?></p>
                                <p><strong>Student ID:</strong> <?php echo htmlspecialchars($exam['student_id']); ?></p>
                                <p><strong>Exam Date:</strong> <?php echo date('d M Y', strtotime($exam['exam_date'])); ?></p>
                            </div>

                            <div class="instruction-card">
                                <h4><i class="fas fa-list-alt"></i> Exam Pattern</h4>
                                <ul>
                                    <li>Total Questions: <strong>100</strong></li>
                                    <li>Time Duration: <strong>180 Minutes (3 Hours)</strong></li>
                                    <li>Question Type: Multiple Choice (MCQ)</li>
                                    <li>Marking: +4 for correct, -1 for wrong, 0 for unattempted</li>
                                    <li>Passing Percentage: 40%</li>
                                </ul>
                            </div>

                            <div class="instruction-card">
                                <h4><i class="fas fa-exclamation-triangle"></i> Important Instructions</h4>
                                <ul>
                                    <li>Do not refresh the page during the exam</li>
                                    <li>All questions are compulsory</li>
                                    <li>Timer will be shown on the screen</li>
                                    <li>Auto-save feature is enabled every 30 seconds</li>
                                    <li>You can navigate between questions using the question palette</li>
                                    <li>Submit only when you are sure - you cannot retake the exam</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="instruction-card text-center">
                                <h4><i class="fas fa-clock"></i> Ready to Start?</h4>
                                <div class="mb-4">
                                    <i class="fas fa-laptop fa-4x mb-3"></i>
                                    <p>Ensure you have stable internet connection</p>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <a href="exam_interface.php?exam_id=<?php echo $exam_id; ?>" class="btn btn-success btn-lg">
                                        <i class="fas fa-play-circle"></i> Start Exam Now
                                    </a>
                                    <a href="student_exams.php" class="btn btn-outline-light">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                </div>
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