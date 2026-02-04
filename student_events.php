<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// First, let's create the necessary tables if they don't exist
$create_tables = [
    "CREATE TABLE IF NOT EXISTS event_registrations (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        event_id INT(11) NOT NULL,
        student_id INT(11) NOT NULL,
        registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('registered', 'attended', 'cancelled') DEFAULT 'registered',
        UNIQUE KEY unique_registration (event_id, student_id)
    )",
    
    "CREATE TABLE IF NOT EXISTS event_photos (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        event_id INT(11) NOT NULL,
        photo_path VARCHAR(255) NOT NULL,
        caption TEXT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS event_reports (
        id INT(11) PRIMARY KEY AUTO_INCREMENT,
        event_id INT(11) NOT NULL,
        report_path VARCHAR(255) NOT NULL,
        title VARCHAR(255),
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

foreach($create_tables as $query) {
    try {
        $db->exec($query);
    } catch(PDOException $e) {
        error_log("Table creation error: " . $e->getMessage());
    }
}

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

// Get student info for display
$student_query = "SELECT full_name, student_id FROM students WHERE id = ?";
$student_stmt = $db->prepare($student_query);
$student_stmt->execute([$_SESSION['student_id']]);
$student_info = $student_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events & Activities - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.css">
       <link rel="stylesheet" href="css/student_sidebar.css">

    <style>
        .event-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .registered-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 2;
        }
        .event-header {
            background: linear-gradient(135deg, #00b09b, #96c93d);
            color: white;
            padding: 20px;
        }
        .upcoming-event {
            border-left: 5px solid #28a745;
        }
        .past-event {
            border-left: 5px solid #6c757d;
        }
        .photo-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .photo-item {
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        .photo-item:hover {
            transform: scale(1.05);
        }
        .photo-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        .report-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: background-color 0.3s ease;
        }
        .report-item:hover {
            background-color: #f8f9fa;
        }
        .event-stat {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 20px;
        }
        .event-stat i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .share-options {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .countdown {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
              <?php include 'student_sidebar.php'; ?>
            <!-- Main Content -->
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center py-3 mb-4 border-bottom">
                    <h2 class="h3 mb-0">
                        <i class="fas fa-calendar-alt text-success me-2"></i>
                        Events & Activities
                    </h2>
                    <div class="d-flex align-items-center">
                        <span class="me-3 text-muted">
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars($student_info['full_name'] ?? 'Student'); ?>
                        </span>
                        <a href="student_dashboard.php" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="event-stat">
                            <i class="fas fa-calendar-plus"></i>
                            <h4><?php echo count($upcoming_events); ?></h4>
                            <p>Upcoming Events</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="event-stat">
                            <i class="fas fa-history"></i>
                            <h4><?php echo count($past_events); ?></h4>
                            <p>Past Events</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="event-stat">
                            <i class="fas fa-check-circle"></i>
                            <h4><?php echo count($registered_events); ?></h4>
                            <p>Your Registrations</p>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-plus me-2"></i>
                            Upcoming Events
                            <span class="badge bg-light text-success ms-2"><?php echo count($upcoming_events); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($upcoming_events) > 0): ?>
                            <div class="row">
                                <?php foreach($upcoming_events as $event): 
                                    $is_registered = in_array($event['id'], $registered_events);
                                    $days_until = floor((strtotime($event['event_date']) - time()) / (60 * 60 * 24));
                                ?>
                                <div class="col-lg-6 mb-4">
                                    <div class="card event-card upcoming-event h-100">
                                        <?php if($is_registered): ?>
                                            <span class="registered-badge badge bg-success">
                                                <i class="fas fa-check-circle me-1"></i> Registered
                                            </span>
                                        <?php endif; ?>
                                        
                                        <div class="event-header">
                                            <h5 class="card-title mb-2"><?php echo htmlspecialchars($event['title']); ?></h5>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-light text-dark">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                                </span>
                                                <?php if($days_until >= 0): ?>
                                                    <span class="countdown">
                                                        <?php echo $days_until == 0 ? 'Today' : "In {$days_until} day" . ($days_until > 1 ? 's' : ''); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="card-body">
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                            
                                            <?php if($event['venue']): ?>
                                                <p class="mb-2">
                                                    <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                                    <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="mt-4">
                                                <?php if($is_registered): ?>
                                                    <form method="POST" class="d-inline me-2">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                        <button type="submit" name="cancel_registration" 
                                                                class="btn btn-outline-danger btn-sm"
                                                                onclick="return confirm('Are you sure you want to cancel your registration?')">
                                                            <i class="fas fa-times me-1"></i> Cancel Registration
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" class="d-inline me-2">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                        <button type="submit" name="register_event" 
                                                                class="btn btn-success btn-sm">
                                                            <i class="fas fa-calendar-check me-1"></i> Register Now
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <button class="btn btn-outline-info btn-sm share-event-btn" 
                                                        data-event-id="<?php echo $event['id']; ?>"
                                                        data-event-title="<?php echo htmlspecialchars($event['title']); ?>"
                                                        data-event-date="<?php echo date('d M Y', strtotime($event['event_date'])); ?>"
                                                        data-event-venue="<?php echo htmlspecialchars($event['venue']); ?>">
                                                    <i class="fas fa-share-alt me-1"></i> Share
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Upcoming Events</h5>
                                <p class="text-muted">Check back later for new events and activities.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Past Events -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-2"></i>
                            Past Events
                            <span class="badge bg-light text-dark ms-2"><?php echo count($past_events); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(count($past_events) > 0): ?>
                            <div class="row">
                                <?php foreach($past_events as $event): ?>
                                <div class="col-lg-6 mb-4">
                                    <div class="card event-card past-event h-100">
                                        <div class="event-header" style="background: linear-gradient(135deg, #6c757d, #495057);">
                                            <h5 class="card-title mb-2"><?php echo htmlspecialchars($event['title']); ?></h5>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="badge bg-light text-dark">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('d M Y', strtotime($event['event_date'])); ?>
                                                </span>
                                                <span class="badge bg-warning">Completed</span>
                                            </div>
                                        </div>
                                        
                                        <div class="card-body">
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                            
                                            <?php if($event['venue']): ?>
                                                <p class="mb-3">
                                                    <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                                    <strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="mt-3">
                                                <!-- Event Photos -->
                                                <?php 
                                                $event_photos_count = array_filter($event_photos, function($photo) use ($event) {
                                                    return $photo['event_id'] == $event['id'];
                                                });
                                                if(count($event_photos_count) > 0): ?>
                                                    <button class="btn btn-outline-primary btn-sm me-2 view-photos-btn" 
                                                            data-event-id="<?php echo $event['id']; ?>"
                                                            data-event-title="<?php echo htmlspecialchars($event['title']); ?>">
                                                        <i class="fas fa-images me-1"></i> 
                                                        Photos (<?php echo count($event_photos_count); ?>)
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <!-- Event Reports -->
                                                <?php 
                                                $event_reports_count = array_filter($event_reports, function($report) use ($event) {
                                                    return $report['event_id'] == $event['id'];
                                                });
                                                if(count($event_reports_count) > 0): ?>
                                                    <button class="btn btn-outline-info btn-sm view-reports-btn" 
                                                            data-event-id="<?php echo $event['id']; ?>"
                                                            data-event-title="<?php echo htmlspecialchars($event['title']); ?>">
                                                        <i class="fas fa-file-pdf me-1"></i> 
                                                        Reports (<?php echo count($event_reports_count); ?>)
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-history fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Past Events</h5>
                                <p class="text-muted">No events have been completed yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Share Event Modal -->
    <div class="modal fade" id="shareEventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Share Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="share-options">
                        <div class="mb-3">
                            <label class="form-label">Share this event with others:</label>
                            <textarea class="form-control" id="shareText" rows="3" readonly></textarea>
                        </div>
                        <div class="d-grid gap-2 d-md-flex">
                            <button class="btn btn-primary flex-fill" onclick="copyShareText()">
                                <i class="fas fa-copy me-1"></i> Copy Text
                            </button>
                            <a href="#" class="btn btn-success flex-fill" id="whatsappShare">
                                <i class="fab fa-whatsapp me-1"></i> WhatsApp
                            </a>
                            <button class="btn btn-info flex-fill" onclick="shareViaEmail()">
                                <i class="fas fa-envelope me-1"></i> Email
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Photos Modal -->
    <div class="modal fade" id="eventPhotosModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventPhotosTitle">Event Photos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="eventPhotosGallery" class="photo-gallery">
                        <!-- Photos will be loaded here dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Reports Modal -->
    <div class="modal fade" id="eventReportsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventReportsTitle">Event Reports</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="eventReportsList">
                        <!-- Reports will be loaded here dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/viewerjs/1.11.6/viewer.min.js"></script>
    <script>
        // Share Event Functionality
        document.querySelectorAll('.share-event-btn').forEach(button => {
            button.addEventListener('click', function() {
                const eventId = this.getAttribute('data-event-id');
                const eventTitle = this.getAttribute('data-event-title');
                const eventDate = this.getAttribute('data-event-date');
                const eventVenue = this.getAttribute('data-event-venue');
                
                const shareMessage = `🎉 Check out this event!\n\n` +
                                   `📅 ${eventTitle}\n` +
                                   `📅 Date: ${eventDate}\n` +
                                   `📍 Venue: ${eventVenue}\n\n` +
                                   `Join us for this amazing event!`;
                
                document.getElementById('shareText').value = shareMessage;
                
                // Setup WhatsApp share
                const whatsappBtn = document.getElementById('whatsappShare');
                whatsappBtn.href = `https://wa.me/?text=${encodeURIComponent(shareMessage)}`;
                
                const shareModal = new bootstrap.Modal(document.getElementById('shareEventModal'));
                shareModal.show();
            });
        });

        // Copy Share Text
        function copyShareText() {
            const shareText = document.getElementById('shareText');
            shareText.select();
            shareText.setSelectionRange(0, 99999);
            document.execCommand('copy');
            
            // Show temporary feedback
            const originalText = event.target.innerHTML;
            event.target.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
            setTimeout(() => {
                event.target.innerHTML = originalText;
            }, 2000);
        }

        // Share via Email
        function shareViaEmail() {
            const shareText = document.getElementById('shareText').value;
            const subject = 'Check out this event!';
            const mailtoLink = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(shareText)}`;
            window.location.href = mailtoLink;
        }

        // View Event Photos
        document.querySelectorAll('.view-photos-btn').forEach(button => {
            button.addEventListener('click', function() {
                const eventId = this.getAttribute('data-event-id');
                const eventTitle = this.getAttribute('data-event-title');
                
                document.getElementById('eventPhotosTitle').textContent = `Photos - ${eventTitle}`;
                
                // In a real application, you would fetch photos via AJAX
                // For demo purposes, we'll show sample photos
                const samplePhotos = [
                    'https://via.placeholder.com/400x300/667eea/white?text=Event+Photo+1',
                    'https://via.placeholder.com/400x300/764ba2/white?text=Event+Photo+2',
                    'https://via.placeholder.com/400x300/f093fb/white?text=Event+Photo+3',
                    'https://via.placeholder.com/400x300/4facfe/white?text=Event+Photo+4',
                    'https://via.placeholder.com/400x300/43e97b/white?text=Event+Photo+5',
                    'https://via.placeholder.com/400x300/ff9a9e/white?text=Event+Photo+6'
                ];
                
                const galleryHtml = samplePhotos.map(photo => `
                    <div class="photo-item">
                        <img src="${photo}" alt="Event Photo" class="img-fluid">
                    </div>
                `).join('');
                
                document.getElementById('eventPhotosGallery').innerHTML = galleryHtml;
                
                // Initialize image viewer
                const gallery = document.getElementById('eventPhotosGallery');
                const viewer = new Viewer(gallery, {
                    navbar: false,
                    title: false,
                    toolbar: {
                        zoomIn: 1,
                        zoomOut: 1,
                        oneToOne: 1,
                        reset: 1,
                        prev: 1,
                        play: 0,
                        next: 1,
                        rotateLeft: 1,
                        rotateRight: 1,
                        flipHorizontal: 1,
                        flipVertical: 1,
                    }
                });
                
                const photosModal = new bootstrap.Modal(document.getElementById('eventPhotosModal'));
                photosModal.show();
            });
        });

        // View Event Reports
        document.querySelectorAll('.view-reports-btn').forEach(button => {
            button.addEventListener('click', function() {
                const eventId = this.getAttribute('data-event-id');
                const eventTitle = this.getAttribute('data-event-title');
                
                document.getElementById('eventReportsTitle').textContent = `Reports - ${eventTitle}`;
                
                // Sample reports data
                const sampleReports = [
                    { title: 'Event Summary Report', date: '2024-01-15', size: '2.4 MB' },
                    { title: 'Participant Feedback Analysis', date: '2024-01-16', size: '1.8 MB' },
                    { title: 'Photo Gallery Compilation', date: '2024-01-17', size: '5.2 MB' }
                ];
                
                const reportsHtml = sampleReports.map(report => `
                    <div class="report-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">${report.title}</h6>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>${report.date} • 
                                    <i class="fas fa-file me-1"></i>${report.size}
                                </small>
                            </div>
                            <button class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-download me-1"></i> Download
                            </button>
                        </div>
                    </div>
                `).join('');
                
                document.getElementById('eventReportsList').innerHTML = reportsHtml;
                
                const reportsModal = new bootstrap.Modal(document.getElementById('eventReportsModal'));
                reportsModal.show();
            });
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>