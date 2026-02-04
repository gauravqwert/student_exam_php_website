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

// Get exam result
$query = "SELECT er.*, c.course_name, s.full_name, s.student_id 
          FROM exam_results er 
          JOIN exam_requests ex ON er.exam_id = ex.id 
          JOIN courses c ON ex.course_id = c.id 
          JOIN students s ON er.student_id = s.id 
          WHERE er.exam_id = :exam_id AND er.student_id = :student_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':exam_id', $exam_id);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$result) {
    header("Location: student_exams.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Result - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0"><i class="fas fa-award"></i> Exam Result</h3>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <h4><?php echo htmlspecialchars($result['course_name']); ?></h4>
                            <p class="text-muted">Student: <?php echo htmlspecialchars($result['full_name']); ?> (<?php echo htmlspecialchars($result['student_id']); ?>)</p>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $result['total_questions']; ?></h5>
                                        <p class="card-text">Total Questions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $result['correct_answers']; ?></h5>
                                        <p class="card-text">Correct</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card bg-danger text-white">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $result['wrong_answers']; ?></h5>
                                        <p class="card-text">Wrong</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card bg-warning">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $result['unattempted']; ?></h5>
                                        <p class="card-text">Unattempted</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h3 class="<?php echo $result['status'] == 'Pass' ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo $result['status']; ?>
                                        </h3>
                                        <p class="text-muted">Result</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h3 class="text-primary"><?php echo round($result['percentage'], 2); ?>%</h3>
                                        <p class="text-muted">Percentage</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="student_exams.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left"></i> Back to Exams
                            </a>
                            <a href="student_dashboard.php" class="btn btn-success">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>