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

// Get student's enrolled courses
$query = "SELECT c.* FROM courses c 
          WHERE c.course_name = :course_name";
$stmt = $db->prepare($query);
$stmt->bindParam(':course_name', $student['course']);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - NSVT®-AEC</title>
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
                    <h3>My Courses</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <div class="row">
                    <?php if(count($courses) > 0): ?>
                        <?php foreach($courses as $course): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0"><?php echo $course['course_name']; ?></h5>
                                </div>
                                <div class="card-body">
                                    <p><strong>Course Code:</strong> <?php echo $course['course_code']; ?></p>
                                    <p><strong>Duration:</strong> <?php echo $course['duration']; ?></p>
                                    <p><strong>Fees:</strong> ₹<?php echo number_format($course['fees'], 2); ?></p>
                                    <?php if($course['description']): ?>
                                        <p><strong>Description:</strong> <?php echo $course['description']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Courses Enrolled</h5>
                                    <p class="text-muted">You are not enrolled in any courses yet.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Additional Course Information -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Course Progress</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Current Course: <?php echo $student['course']; ?></h6>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: 65%" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100">65% Complete</div>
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