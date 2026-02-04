<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get student exam requests
$query = "SELECT er.*, c.course_name 
          FROM exam_requests er 
          JOIN courses c ON er.course_id = c.id 
          WHERE er.student_id = :student_id 
          ORDER BY er.exam_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check for each exam if it's already attempted
$exam_attempts = [];
foreach($exams as $exam) {
    $check_attempt_query = "SELECT id FROM exam_results WHERE exam_id = :exam_id AND student_id = :student_id";
    $check_attempt_stmt = $db->prepare($check_attempt_query);
    $check_attempt_stmt->bindParam(':exam_id', $exam['id']);
    $check_attempt_stmt->bindParam(':student_id', $_SESSION['student_id']);
    $check_attempt_stmt->execute();
    $exam_attempts[$exam['id']] = $check_attempt_stmt->rowCount() > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>My Exams</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Upcoming Exams -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-clock"></i> Upcoming Exams</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $upcoming_exams = array_filter($exams, function($exam) {
                            return $exam['status'] == 'approved' && 
                                   strtotime($exam['exam_date']) >= strtotime(date('Y-m-d'));
                        });
                        ?>
                        
                        <?php if(count($upcoming_exams) > 0): ?>
                            <div class="row">
                                <?php foreach($upcoming_exams as $exam): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card border-warning">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo $exam['course_name']; ?></h5>
                                            <p class="card-text">
                                                <strong>Date:</strong> <?php echo date('d M Y', strtotime($exam['exam_date'])); ?><br>
                                                <strong>Status:</strong> 
                                                <span class="badge bg-success">Approved</span>
                                                <?php if($exam_attempts[$exam['id']]): ?>
                                                    <span class="badge bg-info ms-1">Completed</span>
                                                <?php endif; ?>
                                            </p>
                                            <div class="d-grid gap-2">
                                                <?php if(!$exam_attempts[$exam['id']]): ?>
                                                    <a href="exam_interface.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-warning btn-sm">
                                                        <i class="fas fa-play"></i> Start Exam
                                                    </a>
                                                <?php else: ?>
                                                    <a href="exam_result.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-info btn-sm">
                                                        <i class="fas fa-chart-bar"></i> View Result
                                                    </a>
                                                <?php endif; ?>
                                                <button class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-book"></i> View Syllabus
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No upcoming exams scheduled</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- All Exams -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">All Exam Requests</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Request Date</th>
                                        <th>Exam Date</th>
                                        <th>Status</th>
                                        <th>Attempt Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($exams as $exam): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($exam['course_name']); ?></td>
                                        <td><?php echo date('d-M-Y', strtotime($exam['request_date'])); ?></td>
                                        <td><?php echo date('d-M-Y', strtotime($exam['exam_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $exam['status'] == 'approved' ? 'success' : 
                                                    ($exam['status'] == 'rejected' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($exam['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($exam_attempts[$exam['id']]): ?>
                                                <span class="badge bg-info">Completed</span>
                                            <?php elseif($exam['status'] == 'approved'): ?>
                                                <span class="badge bg-warning">Not Attempted</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($exam['status'] == 'approved'): ?>
                                                <?php if(!$exam_attempts[$exam['id']]): ?>
                                                    <a href="exam_interface.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-success">
                                                        <i class="fas fa-play"></i> Start Exam
                                                    </a>
                                                <?php else: ?>
                                                    <a href="exam_result.php?exam_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-chart-bar"></i> View Result
                                                    </a>
                                                <?php endif; ?>
                                            <?php elseif($exam['status'] == 'pending'): ?>
                                                <span class="text-muted">Waiting for approval</span>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-secondary" disabled>
                                                    Not Available
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Exam Instructions -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Exam Instructions</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">1. Arrive at the exam center 30 minutes before the scheduled time</li>
                            <li class="list-group-item">2. Carry your admit card and valid ID proof</li>
                            <li class="list-group-item">3. Electronic devices are not allowed in the exam hall</li>
                            <li class="list-group-item">4. Follow all instructions given by the invigilator</li>
                            <li class="list-group-item">5. Maintain silence during the examination</li>
                            <li class="list-group-item">6. Once started, you cannot pause or restart the exam</li>
                            <li class="list-group-item">7. Results will be available immediately after submission</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>