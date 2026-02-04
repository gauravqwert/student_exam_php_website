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

// Add news/event
if($_POST && isset($_POST['add_news_event'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $event_date = $_POST['event_date'];
    $venue = $_POST['venue'] ?: null;
    $status = $_POST['status'];
    
    $query = "INSERT INTO news_events (title, description, event_date, venue, status) 
              VALUES (:title, :description, :event_date, :venue, :status)";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':event_date' => $event_date,
        ':venue' => $venue,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "News/Event added successfully!";
    } else {
        $_SESSION['error'] = "Failed to add news/event!";
    }
    header("Location: news_events.php");
    exit();
}

// Update news/event
if($_POST && isset($_POST['update_news_event'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $event_date = $_POST['event_date'];
    $venue = $_POST['venue'] ?: null;
    $status = $_POST['status'];
    
    $query = "UPDATE news_events SET title = :title, description = :description, 
              event_date = :event_date, venue = :venue, status = :status 
              WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([
        ':id' => $id,
        ':title' => $title,
        ':description' => $description,
        ':event_date' => $event_date,
        ':venue' => $venue,
        ':status' => $status
    ])) {
        $_SESSION['success'] = "News/Event updated successfully!";
    } else {
        $_SESSION['error'] = "Failed to update news/event!";
    }
    header("Location: news_events.php");
    exit();
}

// Delete news/event
if(isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    $query = "DELETE FROM news_events WHERE id = :id";
    $stmt = $db->prepare($query);
    
    if($stmt->execute([':id' => $id])) {
        $_SESSION['success'] = "News/Event deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete news/event!";
    }
    header("Location: news_events.php");
    exit();
}

// Get news & events
$news_events = $db->query("SELECT * FROM news_events ORDER BY event_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News & Events - NSVT®-AEC</title>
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
         .news-event-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .news-event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .action-buttons {
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .status-badge {
            min-width: 100px;
            display: inline-block;
            text-align: center;
        }

        .upcoming-event {
            border-left: 4px solid #28a745 !important;
        }

        .past-event {
            border-left: 4px solid #6c757d !important;
            opacity: 0.8;
        }

        .urgent-event {
            border-left: 4px solid #dc3545 !important;
        }

        .event-date {
            font-weight: 600;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <div class="offset-md-3 col-md-9 col-lg-9 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3>News & Events</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewsEventModal">
                        <i class="fas fa-plus"></i> Add News/Event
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

                <?php if(count($news_events) > 0): ?>
                    <div class="row">
                        <?php foreach($news_events as $item): 
                            $is_past = strtotime($item['event_date']) < time();
                            $is_upcoming = strtotime($item['event_date']) > time();
                            $is_urgent = strtotime($item['event_date']) <= strtotime('+3 days') && strtotime($item['event_date']) >= time();
                        ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 news-event-card <?php echo $is_past ? 'past-event' : ($is_urgent ? 'urgent-event' : 'upcoming-event'); ?>">
                                <div class="card-header bg-<?php echo $item['status'] == 'active' ? 'success' : 'secondary'; ?> text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($item['title']); ?></h5>
                                    <?php if($is_urgent): ?>
                                        <span class="badge bg-danger">URGENT</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                                    <div class="event-details">
                                        <p class="mb-2">
                                            <i class="fas fa-calendar text-primary"></i>
                                            <strong class="event-date">
                                                <?php echo date('d M Y', strtotime($item['event_date'])); ?>
                                            </strong>
                                        </p>
                                        <?php if($item['venue']): ?>
                                            <p class="mb-2">
                                                <i class="fas fa-map-marker-alt text-danger"></i>
                                                <strong>Venue:</strong> <?php echo htmlspecialchars($item['venue']); ?>
                                            </p>
                                        <?php endif; ?>
                                        <p class="mb-0">
                                            <i class="fas fa-info-circle text-info"></i>
                                            <strong>Status:</strong> 
                                            <span class="badge status-badge bg-<?php 
                                                echo $item['status'] == 'active' ? 'success' : 
                                                    ($is_past ? 'secondary' : 'primary'); 
                                            ?>">
                                                <?php echo $is_past ? 'Completed' : ucfirst($item['status']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="btn-group w-100 action-buttons">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editNewsEventModal" 
                                                onclick="editNewsEvent(
                                                    '<?php echo $item['id']; ?>',
                                                    '<?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?>',
                                                    `<?php echo htmlspecialchars($item['description'], ENT_QUOTES); ?>`,
                                                    '<?php echo date('Y-m-d', strtotime($item['event_date'])); ?>',
                                                    '<?php echo $item['venue'] ? htmlspecialchars($item['venue'], ENT_QUOTES) : ''; ?>',
                                                    '<?php echo htmlspecialchars($item['status'], ENT_QUOTES); ?>'
                                                )">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteNewsEventModal" 
                                                onclick="setDeleteId(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-alt fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No News & Events Available</h4>
                        <p class="text-muted">Add your first news or event to get started.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewsEventModal">
                            <i class="fas fa-plus"></i> Add First News/Event
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add News/Event Modal -->
    <div class="modal fade" id="addNewsEventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add News/Event</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control" placeholder="Enter title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter description" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Event Date</label>
                            <input type="date" name="event_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Venue (Optional)</label>
                            <input type="text" name="venue" class="form-control" placeholder="Enter venue">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add_news_event" class="btn btn-primary">Add News/Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit News/Event Modal -->
    <div class="modal fade" id="editNewsEventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title">Edit News/Event</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Event Date</label>
                            <input type="date" name="event_date" id="edit_event_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Venue (Optional)</label>
                            <input type="text" name="venue" id="edit_venue" class="form-control" placeholder="Enter venue">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_news_event" class="btn btn-warning">Update News/Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteNewsEventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete news/event: <strong id="deleteNewsEventTitle"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="deleteConfirmBtn" class="btn btn-danger">Delete News/Event</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
        // Function to populate edit modal with news/event data
        function editNewsEvent(id, title, description, eventDate, venue, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_event_date').value = eventDate;
            document.getElementById('edit_venue').value = venue || '';
            document.getElementById('edit_status').value = status;
        }

        // Function to set delete confirmation
        function setDeleteId(id, title) {
            document.getElementById('deleteNewsEventTitle').textContent = title;
            document.getElementById('deleteConfirmBtn').href = 'news_events.php?delete_id=' + id;
        }

        // Auto-show modals if there are errors
        <?php if(isset($_SESSION['error'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?php if(isset($_POST['add_news_event'])): ?>
                    var addModal = new bootstrap.Modal(document.getElementById('addNewsEventModal'));
                    addModal.show();
                <?php elseif(isset($_POST['update_news_event'])): ?>
                    var editModal = new bootstrap.Modal(document.getElementById('editNewsEventModal'));
                    editModal.show();
                <?php endif; ?>
            });
        <?php endif; ?>

        // Set default event date to tomorrow
        document.addEventListener('DOMContentLoaded', function() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.querySelector('input[name="event_date"]').value = tomorrow.toISOString().split('T')[0];
        });
    </script>
</body>
</html>