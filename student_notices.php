<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get all active notices
$query = "SELECT * FROM notices WHERE status = 'active' ORDER BY publish_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$notices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices - NSVT®-AEC</title>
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
                    <h3>Notices</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <div class="row">
                    <?php if(count($notices) > 0): ?>
                        <?php foreach($notices as $notice): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card h-100 border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><?php echo $notice['title']; ?></h5>
                                </div>
                                <div class="card-body">
                                    <p class="card-text"><?php echo nl2br($notice['content']); ?></p>
                                </div>
                                <div class="card-footer">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">
                                                Published: <?php echo date('d-M-Y', strtotime($notice['publish_date'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-6 text-end">
                                            <?php if($notice['expiry_date']): ?>
                                                <small class="text-muted">
                                                    Expires: <?php echo date('d-M-Y', strtotime($notice['expiry_date'])); ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Notices Available</h5>
                                    <p class="text-muted">There are no notices at the moment.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>