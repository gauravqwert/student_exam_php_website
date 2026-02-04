<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Handle event registration
if(isset($_POST['register_event'])) {
    $event_id = $_POST['event_id'];
    $student_id = $_SESSION['student_id'];
    
    // Check if already registered
    $check_query = "SELECT * FROM event_registrations 
                    WHERE event_id = ? AND student_id = ?";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute([$event_id, $student_id]);
    
    if($check_stmt->rowCount() == 0) {
        // Register for event
        $register_query = "INSERT INTO event_registrations (event_id, student_id) 
                           VALUES (?, ?)";
        $register_stmt = $db->prepare($register_query);
        if($register_stmt->execute([$event_id, $student_id])) {
            $_SESSION['success'] = "Successfully registered for the event!";
        } else {
            $_SESSION['error'] = "Failed to register for the event.";
        }
    } else {
        $_SESSION['error'] = "You are already registered for this event.";
    }
    header("Location: student_events.php");
    exit();
}

// Handle event cancellation
if(isset($_POST['cancel_registration'])) {
    $event_id = $_POST['event_id'];
    $student_id = $_SESSION['student_id'];
    
    $cancel_query = "DELETE FROM event_registrations 
                     WHERE event_id = ? AND student_id = ?";
    $cancel_stmt = $db->prepare($cancel_query);
    if($cancel_stmt->execute([$event_id, $student_id])) {
        $_SESSION['success'] = "Event registration cancelled successfully!";
    } else {
        $_SESSION['error'] = "Failed to cancel registration.";
    }
    header("Location: student_events.php");
    exit();
}

// Get all events
$query = "SELECT * FROM news_events 
          WHERE status = 'active' 
          ORDER BY event_date DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's event registrations
$registration_query = "SELECT event_id FROM event_registrations 
                       WHERE student_id = ?";
$registration_stmt = $db->prepare($registration_query);
$registration_stmt->execute([$_SESSION['student_id']]);
$registered_events = $registration_stmt->fetchAll(PDO::FETCH_COLUMN);

// Get event photos and reports for past events
$photos_query = "SELECT ep.*, ne.title as event_title 
                 FROM event_photos ep 
                 JOIN news_events ne ON ep.event_id = ne.id 
                 ORDER BY ep.uploaded_at DESC";
$photos_stmt = $db->prepare($photos_query);
$photos_stmt->execute();
$event_photos = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);

$reports_query = "SELECT er.*, ne.title as event_title 
                  FROM event_reports er 
                  JOIN news_events ne ON er.event_id = ne.id 
                  ORDER BY er.uploaded_at DESC";
$reports_stmt = $db->prepare($reports_query);
$reports_stmt->execute();
$event_reports = $reports_stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate upcoming and past events
$upcoming_events = array_filter($events, function($event) {
    return strtotime($event['event_date']) >= strtotime(date('Y-m-d'));
});
$past_events = array_filter($events, function($event) {
    return strtotime($event['event_date']) < strtotime(date('Y-m-d'));
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/student_sidebar.css">
    <style>
        .event-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .registered-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        .photo-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .photo-item {
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
        }
        .photo-item img {
            width: 100%;
            height: 100px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'student_sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>Events & Activities</h3>
                    <a href="student_dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Success/Error Messages -->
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

                <!-- Upcoming Events -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-plus"></i> Upcoming Events</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($upcoming_events) > 0): ?>
                            <div class="row">
                                <?php foreach($upcoming_events as $event): 
                                    $is_registered = in_array($event['id'], $registered_events);
                                ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card border-success event-card position-relative">
                                        <?php if($is_registered): ?>
                                            <span class="registered-badge badge bg-success">
                                                <i class="fas fa-check-circle"></i> Registered
                                            </span>
                                        <?php endif; ?>
                                        <div class="card-body">
                                            <h5 class="card-title text-success"><?php echo htmlspecialchars($event['title']); ?></h5>
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i>
                                                        <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                                    </small>
                                                </div>
                                                <div class="col-6 text-end">
                                                    <?php if($event['venue']): ?>
                                                        <small class="text-muted">
                                                            <i class="fas fa-map-marker-alt"></i>
                                                            <?php echo htmlspecialchars($event['venue']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <?php if($is_registered): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                        <button type="submit" name="cancel_registration" 
                                                                class="btn btn-sm btn-outline-danger"
                                                                onclick="return confirm('Are you sure you want to cancel your registration?')">
                                                            <i class="fas fa-times"></i> Cancel Registration
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                        <button type="submit" name="register_event" 
                                                                class="btn btn-sm btn-outline-success">
                                                            <i class="fas fa-calendar-check"></i> Register
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-sm btn-outline-info share-btn" 
                                                        data-title="<?php echo htmlspecialchars($event['title']); ?>"
                                                        data-date="<?php echo date('d M Y', strtotime($event['event_date'])); ?>"
                                                        data-venue="<?php echo htmlspecialchars($event['venue']); ?>">
                                                    <i class="fas fa-share-alt"></i> Share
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
                                <p class="text-muted mb-0">No upcoming events scheduled</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Past Events -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Past Events</h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($past_events) > 0): ?>
                            <div class="row">
                                <?php foreach($past_events as $event): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card border-secondary event-card">
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i>
                                                        <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                                    </small>
                                                </div>
                                                <div class="col-6 text-end">
                                                    <span class="badge bg-secondary">Completed</span>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <!-- View Photos Button -->
                                                <?php 
                                                $event_photos_count = array_filter($event_photos, function($photo) use ($event) {
                                                    return $photo['event_id'] == $event['id'];
                                                });
                                                if(count($event_photos_count) > 0): ?>
                                                    <button class="btn btn-sm btn-outline-primary view-photos-btn" 
                                                            data-event-id="<?php echo $event['id']; ?>"
                                                            data-event-title="<?php echo htmlspecialchars($event['title']); ?>">
                                                        <i class="fas fa-images"></i> View Photos (<?php echo count($event_photos_count); ?>)
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <!-- View Reports Button -->
                                                <?php 
                                                $event_reports_count = array_filter($event_reports, function($report) use ($event) {
                                                    return $report['event_id'] == $event['id'];
                                                });
                                                if(count($event_reports_count) > 0): ?>
                                                    <button class="btn btn-sm btn-outline-info view-reports-btn" 
                                                            data-event-id="<?php echo $event['id']; ?>"
                                                            data-event-title="<?php echo htmlspecialchars($event['title']); ?>">
                                                        <i class="fas fa-file-pdf"></i> Reports (<?php echo count($event_reports_count); ?>)
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No past events recorded</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Event Calendar Placeholder -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt"></i> Event Calendar</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center py-4">
                            <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Event calendar will be displayed here</p>
                            <small class="text-muted">(Calendar integration requires additional setup)</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Share Modal -->
    <div class="modal fade" id="shareModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Share Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Share this event:</label>
                        <input type="text" class="form-control" id="share-url" readonly>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary flex-fill" onclick="copyShareUrl()">
                            <i class="fas fa-copy"></i> Copy Link
                        </button>
                        <a href="#" class="btn btn-success flex-fill" id="whatsapp-share">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Photos Modal -->
    <div class="modal fade" id="photosModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="photosModalTitle">Event Photos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="photosGallery" class="photo-gallery">
                        <!-- Photos will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reports Modal -->
    <div class="modal fade" id="reportsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="reportsModalTitle">Event Reports</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="reportsList">
                        <!-- Reports will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Share functionality
        document.querySelectorAll('.share-btn').forEach(button => {
            button.addEventListener('click', function() {
                const title = this.getAttribute('data-title');
                const date = this.getAttribute('data-date');
                const venue = this.getAttribute('data-venue');
                
                const shareText = `Check out this event: ${title} on ${date} at ${venue}`;
                const shareUrl = window.location.href;
                
                document.getElementById('share-url').value = shareText + ' - ' + shareUrl;
                
                // Set up WhatsApp share
                const whatsappBtn = document.getElementById('whatsapp-share');
                whatsappBtn.href = `https://wa.me/?text=${encodeURIComponent(shareText + ' ' + shareUrl)}`;
                
                const shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
                shareModal.show();
            });
        });

        // Copy share URL
        function copyShareUrl() {
            const shareUrl = document.getElementById('share-url');
            shareUrl.select();
            shareUrl.setSelectionRange(0, 99999);
            document.execCommand('copy');
            alert('Link copied to clipboard!');
        }

        // View photos functionality
        document.querySelectorAll('.view-photos-btn').forEach(button => {
            button.addEventListener('click', function() {
                const eventId = this.getAttribute('data-event-id');
                const eventTitle = this.getAttribute('data-event-title');
                
                document.getElementById('photosModalTitle').textContent = `Photos - ${eventTitle}`;
                
                // In a real application, you would fetch photos via AJAX
                // For now, we'll show a message
                document.getElementById('photosGallery').innerHTML = `
                    <div class="col-12 text-center py-3">
                        <i class="fas fa-images fa-2x text-muted mb-2"></i>
                        <p class="text-muted">Photos would be displayed here</p>
                        <small class="text-muted">(Photo gallery integration required)</small>
                    </div>
                `;
                
                const photosModal = new bootstrap.Modal(document.getElementById('photosModal'));
                photosModal.show();
            });
        });

        // View reports functionality
        document.querySelectorAll('.view-reports-btn').forEach(button => {
            button.addEventListener('click', function() {
                const eventId = this.getAttribute('data-event-id');
                const eventTitle = this.getAttribute('data-event-title');
                
                document.getElementById('reportsModalTitle').textContent = `Reports - ${eventTitle}`;
                
                // In a real application, you would fetch reports via AJAX
                document.getElementById('reportsList').innerHTML = `
                    <div class="text-center py-3">
                        <i class="fas fa-file-pdf fa-2x text-muted mb-2"></i>
                        <p class="text-muted">Event reports would be listed here</p>
                        <small class="text-muted">(Report download integration required)</small>
                    </div>
                `;
                
                const reportsModal = new bootstrap.Modal(document.getElementById('reportsModal'));
                reportsModal.show();
            });
        });
    </script>
</body>
</html>